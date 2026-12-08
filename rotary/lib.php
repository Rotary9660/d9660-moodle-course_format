<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/format/topics/lib.php');

/** Rotary course format with native Moodle sections and sequential activity navigation. */
class format_rotary extends format_topics {
    public function course_format_options($foreditform = false) {
        $options = parent::course_format_options($foreditform);
        $options['coursedisplay']['default'] = COURSE_DISPLAY_SINGLEPAGE;
        return $options;
    }

    public function course_content_footer() {
        global $PAGE;

        $cm = $PAGE->cm;
        if (!$cm || $PAGE->pagetype !== 'mod-' . $cm->modname . '-view') {
            return null;
        }

        $activities = $this->get_learning_activities();
        $position = array_search($cm->id, array_keys($activities), true);
        if ($position === false) {
            return null;
        }

        $sequence = array_values($activities);
        return new \format_rotary\output\activity_navigation(
            $this->get_view_url(null),
            $sequence[$position - 1] ?? null,
            $sequence[$position + 1] ?? null,
        );
    }

    /** Return accessible activities in course order, excluding general items when lessons exist. */
    public function get_learning_activities(): array {
        $general = [];
        $lessons = [];
        foreach ($this->get_modinfo()->get_cms() as $cm) {
            if (!$cm->uservisible || $cm->is_stealth() || !$cm->url || !$cm->is_of_type_that_can_display()) {
                continue;
            }
            if ($cm->sectionnum === 0) {
                $general[$cm->id] = $cm;
            } else {
                $lessons[$cm->id] = $cm;
            }
        }
        return $lessons ?: $general;
    }
}

/** Let Moodle's native editing controls rename a section in this format. */
function format_rotary_inplace_editable($itemtype, $itemid, $newvalue) {
    global $DB;

    if ($itemtype !== 'sectionname' && $itemtype !== 'sectionnamenl') {
        return null;
    }

    $section = $DB->get_record_sql(
        'SELECT s.* FROM {course_sections} s JOIN {course} c ON c.id = s.course WHERE s.id = ? AND c.format = ?',
        [$itemid, 'rotary'],
        MUST_EXIST,
    );
    return course_get_format($section->course)->inplace_editable_update_section_name($section, $itemtype, $newvalue);
}
