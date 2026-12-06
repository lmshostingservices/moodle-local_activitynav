## [1.5.5] - 2026-12-06

### Changed
- **Licence check.** Activity Navigation now needs a one-time unlock for your site (50 LMS Labs credits), like the other LMS Labs paid plugins. Sites that already bought it unlock automatically once the LMS Labs Site ID and API key are entered (in LMS Labs Central Config or in the plugin's settings). Until then the Previous and Next activity buttons are not shown, and the plugin's settings page explains how to unlock it.

### Fixed
- When "Require completion for Next" is on, Moodle's own Next link is locked too until the activity is complete: the Next link in Moodle 5.3's sticky footer (beside "Mark as done") and, on earlier versions, the Next link at the foot of the page, with later activities greyed out in "Jump to". They open again as soon as the activity is complete, for example when the learner clicks "Mark as done".
- Settings refer to LMS Labs rather than AI Grader.

## [v1.5.4] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

## [v1.4.5] - 2025-12-23

### Security
- Added Privacy API provider for GDPR compliance

# Changelog - Activity Navigation Local Plugin

All notable changes to this plugin will be documented in this file.

## [1.4.4] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [400, 500]`)



## [1.4.2] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [1.4.0] - 2025-12-01

### Added
- Enhanced activity navigation
- Progress indicators
- Mobile-responsive design

## [1.0.0] - 2025-06-01

### Added
- Initial release
- Activity navigation sidebar
- Moodle 4.0+ compatibility
