# v0.0.279 ACR-04 stable baseline

Parent [stable v0.0.278](ACR-0.0.278.md) at 5b62407edfc0775f9967f636f3c11cc8f119e45f. Owner confirmed successful testing on btcy.eu and uibms.com.

The pinned ruleset loader leaves the host XML queue intact. The translation check skips strings that cannot match a whole XML element. The standards autoloader runs only during setup and inspection. The Inspector cleans up file objects on failure, checks output buffer ownership and restores the reporting mask after buffer callbacks. The prior assessment digest remains valid for saved grades. New analyses use the new tree digest. No interface, report format, settings or scoring changes.

Local checks on the extracted ZIP
- All 197 first-party PHP files and two modified vendor files passed PHP 7.4 syntax checks.
- Both engines returned byte-identical results on the 197 v0.0.278 files, including all 52 raw findings. The two queued XML diagnostics survived startup and scanning. The loader list and error mask matched the original state.
- PHP 7.4 and PHP 8.4 WebAssembly passed isolation, scoring, assessment, controller, compatibility, accuracy and progressive scan checks. The progressive fixture covered 1,207 PHP files and 42,645 findings. The Windows fixture required forward slashes in the temporary directory path.
- PHP 7.4 also passed conflict, nonremovable buffer and 130,000-finding report checks. Both JavaScript interface tests passed. The legacy portable worker suite required separate runs. Windows denied symbolic links and WebAssembly lacked hard links. Each platform passed the other link case and all common cases.

This is shared-process isolation. PHP classes and constants remain loaded for the request. PHP cannot remove a nonremovable buffer or selectively discard new diagnostics from malformed XML when prior diagnostics are queued.

833 ZIP entries. SHA-256 a677801dc880ecc065a49e04f8be80c3b234440f5f78f528f38c45b51b8861ac
