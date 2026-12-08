<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later

namespace format_rotary\output;

use cm_info;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/** Navigation between accessible course activities. */
class activity_navigation implements renderable, templatable {
    public function __construct(
        private readonly moodle_url $courseurl,
        private readonly ?cm_info $previous,
        private readonly ?cm_info $next,
    ) {
    }

    public function export_for_template(renderer_base $output): stdClass {
        $data = (object) ['courseurl' => $this->courseurl->out(false)];
        foreach (['previous' => $this->previous, 'next' => $this->next] as $direction => $module) {
            if ($module) {
                $data->$direction = [
                    'url' => (new moodle_url($module->url, ['forceview' => 1]))->out(false),
                    'name' => trim(strip_tags($module->get_formatted_name())),
                ];
            }
        }
        return $data;
    }
}
