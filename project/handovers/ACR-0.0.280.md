# v0.0.280 ACR-05 and ACR-06 review build

Parent v0.0.279. Owner subsequently accepted this build. No interface changes.

ACR-05 resolves nine documentation findings and two repeated length checks. The eight standalone ReturnTypeWillChange attributes in the report pass the PHP 8.4 compatibility check. Eight alternative attributes remain flagged. Analysis revision 3 separates cached results. Finish active scans before upgrading. Existing completed reports remain historical.

ACR-06 review of 23 documented observations
- Nine filesystem calls retain direct handles, strict creation modes, atomic replacement and constrained cleanup. Stream operations now reject other resource types.
- Three request observations retain separate parsing and action verification. Malformed merged requests fail before WordPress verification. The original POST bytes must match.
- One database observation retains a separate connection for transaction isolation. Initialization now runs inside the existing warning handler.
- Two display settings observations share a single call. Avoid changing an already disabled setting. The virtual login route still needs core script context for one global assignment.
- Four reporting observations cover saving and restoring the host mask. Keep both calls. The upstream config property requires its exact spelling and false value. Preserve base64 for invalid UTF-8 evidence to maintain lossless exports.
- No new suppression or scoring exemptions. The two verified decoder exceptions remain unchanged.

199 syntax checks passed. PHP 7.4 Windows and JavaScript suite passed 18 of 19. Matching snapshot replacement failed identically on the parent. PHP 8.4 WebAssembly passed all seven runs including replacement. Source window boundaries passed separately.

ZIP SHA-256 26b7da7dae385ba495b007af51ddb396354fba4bc327ff9e2f2f80b828793df9
