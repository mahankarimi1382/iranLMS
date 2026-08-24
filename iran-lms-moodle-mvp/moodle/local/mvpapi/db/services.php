<?php
defined('MOODLE_INTERNAL') || die();
$functions = [
    'local_mvpapi_get_current_user' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_current_user', 'classpath' => '', 'description' => 'MVP API: current user.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_access_context' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_access_context', 'classpath' => '', 'description' => 'MVP API: role and route access context.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_organization_context' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_organization_context', 'classpath' => '', 'description' => 'MVP API: organization context.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_course_certificate' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_course_certificate', 'classpath' => '', 'description' => 'MVP API: current user certificate for a course.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_learner_progress' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_learner_progress', 'classpath' => '', 'description' => 'MVP API: learner progress.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_teacher_get_course_learners' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'teacher_get_course_learners', 'classpath' => '', 'description' => 'MVP API: teacher course learners.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_admin_get_organization_summary' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'admin_get_organization_summary', 'classpath' => '', 'description' => 'MVP API: admin organization summary.', 'type' => 'read', 'ajax' => false, 'capabilities' => 'moodle/site:config'],
    'local_mvpapi_get_learner_report' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_learner_report', 'classpath' => '', 'description' => 'MVP Reporting: learner self report.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_teacher_course_report' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_teacher_course_report', 'classpath' => '', 'description' => 'MVP Reporting: teacher course report.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_export_teacher_course_report_csv' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'export_teacher_course_report_csv', 'classpath' => '', 'description' => 'MVP Reporting: teacher course CSV export.', 'type' => 'read', 'ajax' => false],
    'local_mvpapi_get_organization_report' => ['classname' => 'local_mvpapi\\external', 'methodname' => 'get_organization_report', 'classpath' => '', 'description' => 'MVP Reporting: organization report.', 'type' => 'read', 'ajax' => false],
];
$services = ['MVP API Service' => ['shortname' => 'mvp_api', 'enabled' => 1, 'restrictedusers' => 0, 'downloadfiles' => 1, 'uploadfiles' => 0, 'functions' => [
    'core_webservice_get_site_info', 'core_enrol_get_users_courses', 'core_course_get_courses_by_field', 'core_course_get_contents', 'core_completion_get_activities_completion_status', 'core_completion_get_course_completion_status', 'core_enrol_get_enrolled_users',
    'local_mvpapi_get_current_user', 'local_mvpapi_get_access_context', 'local_mvpapi_get_organization_context', 'local_mvpapi_get_course_certificate', 'local_mvpapi_get_learner_progress', 'local_mvpapi_teacher_get_course_learners', 'local_mvpapi_admin_get_organization_summary', 'local_mvpapi_get_learner_report', 'local_mvpapi_get_teacher_course_report', 'local_mvpapi_export_teacher_course_report_csv', 'local_mvpapi_get_organization_report'
]]];
