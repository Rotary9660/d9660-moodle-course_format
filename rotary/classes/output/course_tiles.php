<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later

namespace format_rotary\output;

use completion_info;
use format_rotary;
use moodle_url;
use renderer_base;
use templatable;

/** Compact learner overview of accessible course sections. */
class course_tiles implements templatable {
    public function __construct(
        private readonly format_rotary $format,
        private readonly array $activities,
        private readonly completion_info $completion,
    ) {
    }

    public function export_for_template(renderer_base $output): array {
        $data = ['sections' => []];
        $counts = [];
        $nextactivity = null;
        $started = false;

        foreach ($this->activities as $activity) {
            $number = (int) $activity->sectionnum;
            $counts[$number] ??= ['tracked' => 0, 'done' => 0];
            $tracked = (bool) $this->completion->is_enabled($activity);
            $done = $tracked && (int) $this->completion->get_data($activity)->completionstate !== COMPLETION_INCOMPLETE;
            $counts[$number]['tracked'] += (int) $tracked;
            $counts[$number]['done'] += (int) $done;
            $started = $started || $done;
            if (!$done && !$nextactivity) {
                $nextactivity = $activity;
            }
        }

        if ($nextactivity) {
            $data['starturl'] = (new moodle_url($nextactivity->url, ['forceview' => 1]))->out(false);
            $data['startlabel'] = get_string($started ? 'continuelearning' : 'startlearning', 'format_rotary');
        }

        foreach ($this->format->get_modinfo()->get_section_info_all() as $section) {
            $number = (int) $section->sectionnum;
            if ($number === 0 || !$section->uservisible || $section->is_orphan()) {
                continue;
            }

            $title = trim(strip_tags($this->format->get_section_name($section)));
            $summary = format_text($section->summary, $section->summaryformat, ['context' => $this->format->get_context()]);
            $summary = preg_replace('~<br\s*/?>|</(?:p|li|div|h[1-6])>~i', ' ', $summary);
            $summary = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($summary), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $tile = [
                'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'summary' => $summary,
                'url' => $this->format->get_view_url($section, ['navigation' => true])->out(false),
            ];
            if (!empty($counts[$number]['tracked'])) {
                $progress = $counts[$number];
                $tile['progress'] = [
                    'percent' => (int) round(100 * $progress['done'] / $progress['tracked']),
                    'label' => get_string('sectionprogress', 'format_rotary', (object) $progress),
                ];
            }
            $data['sections'][] = $tile;
        }
        return $data;
    }
}
