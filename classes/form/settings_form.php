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

namespace quiz_paper\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Settings for students entering their own paper answers.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $sebavailable = $this->_customdata['sebavailable'];

        $mform->addElement('header', 'studententryhdr', get_string('studententry', 'quiz_paper'));
        $mform->setExpanded('studententryhdr');

        $mform->addElement(
            'advcheckbox',
            'studententry',
            get_string('studententry', 'quiz_paper'),
            get_string('studententry_label', 'quiz_paper')
        );
        $mform->addHelpButton('studententry', 'studententry', 'quiz_paper');

        $mform->addElement(
            'date_time_selector',
            'entrystart',
            get_string('entrystart', 'quiz_paper'),
            ['optional' => true]
        );
        $mform->hideIf('entrystart', 'studententry');
        $mform->addElement(
            'date_time_selector',
            'entryend',
            get_string('entryend', 'quiz_paper'),
            ['optional' => true]
        );
        $mform->hideIf('entryend', 'studententry');

        $mform->addElement('text', 'entrycode', get_string('entrycode', 'quiz_paper'), ['size' => 12]);
        $mform->setType('entrycode', PARAM_TEXT);
        $mform->addHelpButton('entrycode', 'entrycode', 'quiz_paper');
        $mform->hideIf('entrycode', 'studententry');

        $mform->addElement(
            'advcheckbox',
            'requireseb',
            get_string('requireseb', 'quiz_paper'),
            get_string('requireseb_label', 'quiz_paper')
        );
        $mform->addHelpButton('requireseb', 'requireseb', 'quiz_paper');
        $mform->hideIf('requireseb', 'studententry');
        if (!$sebavailable) {
            $mform->addElement('static', 'sebmissing', '', get_string('requireseb_missing', 'quiz_paper'));
            $mform->hideIf('sebmissing', 'studententry');
        }

        $mform->addElement('hidden', 'action', 'settings');
        $mform->setType('action', PARAM_ALPHA);

        $this->add_action_buttons(false, get_string('savechanges'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array errors
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['entrystart']) && !empty($data['entryend']) && $data['entryend'] <= $data['entrystart']) {
            $errors['entryend'] = get_string('entryendbeforestart', 'quiz_paper');
        }
        if (!empty($data['requireseb']) && !empty($data['studententry']) && !$this->_customdata['sebavailable']) {
            $errors['requireseb'] = get_string('requireseb_missing', 'quiz_paper');
        }
        return $errors;
    }
}
