#!/usr/bin/env python3
"""Dependency-free integrity checks for the Google Stitch handoff bundle."""
from __future__ import annotations

import csv
from html.parser import HTMLParser
from pathlib import Path
import re
import sys
import zipfile

ROOT = Path(__file__).resolve().parent
SCREENS = ROOT / "screens"

EXPECTED = {
    "01-login.html": ("/login", ["نام کاربری", "رمز عبور", "Moodle Web Services"]),
    "02-home.html": ("/app", ["isAdmin", "isOrganizationManager", "isTeacher", "isLearner"]),
    "03-student-dashboard.html": ("/app/student", ["تعداد دوره‌ها", "فعالیت‌های باقی‌مانده", "گواهی‌های صادرشده"]),
    "04-student-courses.html": ("/app/student/courses", ["نام و کد دوره", "ثبت‌نام", "فعالیت‌ها", "عملیات"]),
    "05-student-course-detail.html": ("/app/student/courses/:courseId", ["کل فعالیت‌ها", "Golden Path", "باز کردن فعالیت", "کد گواهی", "استعلام گواهی"]),
    "06-student-progress.html": ("/app/student/progress", ["فعالیت‌های کامل", "باقی‌مانده", "زمان تکمیل"]),
    "07-student-certificates.html": ("/app/student/certificates", ["عنوان گواهی", "کد استعلام", "تاریخ صدور"]),
    "08-teacher-dashboard.html": ("/app/teacher", ["تعداد فراگیران", "میانگین پیشرفت", "وضعیت فراگیران"]),
    "09-teacher-courses.html": ("/app/teacher/courses", ["کد کوتاه", "شناسه", "مشاهده فراگیران"]),
    "10-teacher-learners.html": ("/app/teacher/learners", ["انتخاب دوره", "ایمیل", "فعالیت‌ها", "کد گواهی"]),
    "11-teacher-reports.html": ("/app/teacher/reports", ["دانلود CSV", "teacher-course-report-MVP-DEMO-101.csv", "کد گواهی"]),
    "12-organization-dashboard.html": ("/app/organization", ["فراگیران", "مدرسان", "ثبت‌نام‌ها", "وضعیت دوره‌های سازمان"]),
    "13-organization-learners.html": ("/app/organization/learners", ["گروه‌های سازمانی", "شناسه سازمانی", "تعداد عضو"]),
    "14-organization-courses.html": ("/app/organization/courses", ["فراگیر", "مدرس", "میانگین پیشرفت", "گواهی صادرشده"]),
    "15-organization-reports.html": ("/app/organization/reports", ["گزارش دوره‌ها", "گزارش گروه‌ها", "Cohort breakdown"]),
    "16-admin-dashboard.html": ("/app/admin", ["سازمان فعال", "وضعیت عملکرد", "ثبت‌نام‌ها"]),
    "17-admin-organizations.html": ("/app/admin/organizations", ["مشخصات سازمان", "idnumber", "Cohorts سازمان"]),
    "18-admin-users.html": ("/app/admin/users", ["تقسیم‌بندی کاربران", "summary-level", "فرم ساخت کاربر"]),
    "19-admin-courses.html": ("/app/admin/courses", ["دوره‌های سامانه", "میانگین پیشرفت", "گواهی صادرشده"]),
    "20-admin-reports.html": ("/app/admin/reports", ["گزارش دوره‌ها", "گزارش Cohortها", "میانگین پیشرفت"]),
    "21-unauthorized.html": ("/app/unauthorized", ["دسترسی غیرمجاز", "403", "بازگشت به خانه"]),
}


class BasicParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.html_attrs: dict[str, str | None] = {}
        self.body_attrs: dict[str, str | None] = {}
        self.style_count = 0
        self.script_count = 0
        self.external_refs: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        values = dict(attrs)
        if tag == "html":
            self.html_attrs = values
        elif tag == "body":
            self.body_attrs = values
        elif tag == "style":
            self.style_count += 1
        elif tag == "script":
            self.script_count += 1
            if values.get("src"):
                self.external_refs.append(values["src"] or "")
        elif tag in {"link", "img", "source", "iframe"}:
            ref = values.get("href") or values.get("src")
            if ref:
                self.external_refs.append(ref)


def fail(errors: list[str], message: str) -> None:
    errors.append(message)


def main() -> int:
    errors: list[str] = []
    files = sorted(SCREENS.glob("*.html"))
    names = {path.name for path in files}
    if names != set(EXPECTED):
        fail(errors, f"Screen file set differs. Missing={sorted(set(EXPECTED)-names)} Extra={sorted(names-set(EXPECTED))}")

    for path in files:
        text = path.read_text(encoding="utf-8")
        route, required = EXPECTED[path.name]
        parser = BasicParser()
        try:
            parser.feed(text)
        except Exception as exc:  # pragma: no cover - reports malformed exports.
            fail(errors, f"{path.name}: HTML parser error: {exc}")
            continue
        if not re.match(r"(?is)^<!doctype html>", text):
            fail(errors, f"{path.name}: missing HTML5 doctype")
        if parser.html_attrs.get("lang") != "fa" or parser.html_attrs.get("dir") != "rtl":
            fail(errors, f"{path.name}: html must be lang=fa and dir=rtl")
        if parser.body_attrs.get("data-route") != route:
            fail(errors, f"{path.name}: expected data-route {route!r}, got {parser.body_attrs.get('data-route')!r}")
        if not parser.body_attrs.get("data-component") or not parser.body_attrs.get("data-role"):
            fail(errors, f"{path.name}: missing component/role metadata")
        if parser.style_count != 1 or parser.script_count != 1:
            fail(errors, f"{path.name}: expected exactly one inline style and script")
        if parser.external_refs:
            fail(errors, f"{path.name}: external dependency found: {parser.external_refs}")
        if '<meta name="stitch-screen-id"' not in text or '<meta name="stitch-source-route"' not in text:
            fail(errors, f"{path.name}: missing Stitch metadata")
        if "GOOGLE STITCH REDESIGN HANDOFF" not in text:
            fail(errors, f"{path.name}: missing handoff contract comment")
        for token in required:
            if token not in text:
                fail(errors, f"{path.name}: required field/action text missing: {token!r}")
        if len(text.encode("utf-8")) > 100_000:
            fail(errors, f"{path.name}: unexpectedly large standalone file")

    manifest = ROOT / "SCREEN-MANIFEST.csv"
    if not manifest.exists():
        fail(errors, "SCREEN-MANIFEST.csv is missing")
    else:
        with manifest.open(encoding="utf-8-sig", newline="") as handle:
            rows = list(csv.DictReader(handle))
        if len(rows) != len(EXPECTED):
            fail(errors, f"Manifest has {len(rows)} rows; expected {len(EXPECTED)}")
        for row in rows:
            file_path = ROOT / row["file"]
            if not file_path.exists():
                fail(errors, f"Manifest references missing file: {row['file']}")

    for required_doc in ["index.html", "README-FA.md", "STITCH-PROMPT-FA.md", "STITCH-MASTER-PROMPT-ALL-SCREENS-FA.txt", "SCREEN-CONTRACT-FA.md"]:
        if not (ROOT / required_doc).exists():
            fail(errors, f"Required handoff document missing: {required_doc}")

    archive = ROOT / "iran-lms-stitch-html-exports.zip"
    if not archive.exists():
        fail(errors, "Download archive is missing: iran-lms-stitch-html-exports.zip")
    else:
        try:
            with zipfile.ZipFile(archive) as bundle:
                archived_html = {name.removeprefix("screens/") for name in bundle.namelist() if name.endswith(".html")}
                bad_member = bundle.testzip()
            if archived_html != set(EXPECTED):
                fail(errors, f"Archive HTML set differs. Missing={sorted(set(EXPECTED)-archived_html)} Extra={sorted(archived_html-set(EXPECTED))}")
            if bad_member:
                fail(errors, f"Archive contains a corrupt member: {bad_member}")
        except zipfile.BadZipFile:
            fail(errors, "Download archive is not a valid ZIP file")

    if errors:
        print(f"FAILED: {len(errors)} issue(s)")
        for error in errors:
            print(f"- {error}")
        return 1
    print(f"PASS: {len(files)} standalone HTML screens validated")
    print("PASS: RTL/FA metadata, inline assets, route metadata and required field/action tokens validated")
    print("PASS: manifest and handoff documents validated")
    return 0


if __name__ == "__main__":
    sys.exit(main())
