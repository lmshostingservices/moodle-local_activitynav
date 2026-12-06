<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Library functions for Activity Navigation plugin.
 *
 * Uses client-side JavaScript to read the course index DOM for reliable
 * navigation in courses with subsections, Tiles, or phased layouts.
 *
 * Supports both Moodle 4.x (legacy callback) and Moodle 5.x (new hook system).
 *
 * @package    local_activitynav
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Legacy callback for Moodle 4.x.
 * In Moodle 5.x, the new hook system in db/hooks.php is used instead.
 * This callback is kept for backward compatibility with Moodle 4.x.
 */
function local_activitynav_before_footer() {
    // Check if we're on Moodle 5.0+ with the new hook system.
    // If so, the hook callback will handle this, so skip the legacy callback.
    if (class_exists('\core\hook\output\before_footer_html_generation')) {
        return;
    }

    // Moodle 4.x - use legacy callback.
    local_activitynav_inject_navigation();
}

/**
 * Shared implementation for injecting activity navigation.
 * Called by both the legacy callback (Moodle 4.x) and the new hook (Moodle 5.x).
 */
function local_activitynav_inject_navigation() {
    static $alreadyinjected = false;

    // Prevent double injection.
    if ($alreadyinjected) {
        return;
    }
    global $PAGE, $COURSE, $USER;

    // Check if plugin is enabled.
    if (!get_config('local_activitynav', 'enabled')) {
        return;
    }

    // Only show on activity pages (mod context).
    if ($PAGE->context->contextlevel !== CONTEXT_MODULE) {
        return;
    }

    // Get the course module.
    $cm = $PAGE->cm;
    if (!$cm) {
        return;
    }

    // Check user has capability.
    if (!has_capability('local/activitynav:view', $PAGE->context)) {
        return;
    }

    // The plugin works once it is unlocked for this site (LMS Labs licence).
    if (!\local_activitynav\unlock_verifier::is_unlocked()) {
        return;
    }

    // Mark as injected to prevent double injection.
    $alreadyinjected = true;

    // Get settings.
    $showprevious = get_config('local_activitynav', 'showprevious') ? true : false;
    $shownext = get_config('local_activitynav', 'shownext') ? true : false;
    $requirecompletion = get_config('local_activitynav', 'requirecompletion') ? true : false;

    // Check current activity completion status for "next" visibility.
    $iscompleted = true; // Default to allowing next.

    if ($requirecompletion) {
        $completioninfo = new \completion_info($COURSE);

        if ($completioninfo->is_enabled($cm)) {
            $completiondata = $completioninfo->get_data($cm, true, $USER->id);

            // Check if completion is complete (COMPLETION_COMPLETE or COMPLETION_COMPLETE_PASS).
            if (
                $completiondata->completionstate == COMPLETION_INCOMPLETE ||
                $completiondata->completionstate == COMPLETION_COMPLETE_FAIL
            ) {
                $iscompleted = false;
            }
        }
    }

    // Activities after this one, in course order. While Next is locked, Moodle's own
    // activity navigation (Next link and Jump to menu) must not lead to them either.
    $laterids = [];
    $seen = false;
    foreach (get_fast_modinfo($COURSE)->get_cms() as $mod) {
        if ((int)$mod->id === (int)$cm->id) {
            $seen = true;
            continue;
        }
        if (!$seen || !$mod->uservisible || empty($mod->url)) {
            continue;
        }
        $laterids[] = (int)$mod->id;
    }

    // Get strings for JavaScript.
    $strings = [
        'previous' => get_string('previousactivity', 'local_activitynav'),
        'next' => get_string('nextactivity', 'local_activitynav'),
        'completionrequired' => get_string('completionrequired', 'local_activitynav'),
    ];

    // Include CSS - use different methods depending on when we're called.
    // In Moodle 5 with hook system, <head> is already printed, so we inject inline styles.
    // In Moodle 4 with legacy callback, we can use the normal CSS include.
    $useinlinecss = class_exists('\core\hook\output\before_footer_html_generation');

    if (!$useinlinecss) {
        // Moodle 4.x - can use normal CSS include.
        $PAGE->requires->css('/local/activitynav/styles.css');
    }

    // Inject JavaScript that reads the course index DOM for navigation.
    // This approach works reliably with subsections, Tiles, and phased courses.
    $config = [
        'cmid' => (int)$cm->id,
        'showPrevious' => $showprevious,
        'showNext' => $shownext,
        'requireCompletion' => $requirecompletion,
        'isCompleted' => $iscompleted,
        'laterCmids' => $laterids,
        'strings' => $strings,
    ];
    $js = file_get_contents(__DIR__ . '/js/navigation.js');
    $PAGE->requires->js_amd_inline(str_replace('ACTIVITYNAV_CONFIG', json_encode($config), $js));
}
