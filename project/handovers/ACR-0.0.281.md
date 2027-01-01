# v0.0.281 ACR-07 stable baseline

Parent v0.0.280 accepted by owner. Owner requested stable promotion. Local PHP 7.4 and PHP 8.4 WebAssembly checks included positive and negative proof cases. Both Inspector interface fixtures passed.

Next batch ACR-08 v0.0.282 is pending. Trace RequestInput callers, verify action-specific nonces and capabilities before mutations, preserve read-only navigation and separately authenticated samplers, and test rejected requests. No interface changes or new suppressions.

The supplied inspection contains 23 reviews and two verified exceptions. Local rescans of the affected files verified five more observations across three operations. A read-only native error mask snapshot, a literal display-off request and a guarded invalid UTF-8 evidence field now have source-based explanations. All scanner evidence remains visible. Developer notes alone cannot establish any of these proofs. Mask writes, authorization across handlers, database connections, stream ownership, global login context, custom handlers and the upstream configuration property still need review.

Analysis revision 4 separates cached results. Finish active inspections before updating. Historical reports are unchanged. Run a fresh scan to apply the checks. The ZIP contains 833 entries and matches SHA-256 b1ad7b71e5ca0e3b8d5d11ac3dff455b8052fe56d6449e83e417aaefb2e14dbc.
