<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');

$format = course_get_format($course);
if (empty($displaysection) && !$PAGE->user_is_editing()) {
    $activities = $format->get_learning_activities();
    $completion = new completion_info($course);
    $overview = new \format_rotary\output\course_tiles($format, $activities, $completion);
    $renderer = $format->get_renderer($PAGE);
    $tiles = $overview->export_for_template($renderer);
    if ($tiles['sections']) {
        echo $renderer->render_from_template('format_rotary/course_tiles', $tiles);
        return;
    }
}

require($CFG->dirroot . '/course/format/topics/format.php');
