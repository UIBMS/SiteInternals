# CAP · Adaptive feature availability

Proposal for owner review · [Audit](handovers/WASMER-2026-12-31.md) · [RTC](RTC.md) · [Acceptance](WASMER-QA.md)

**Decision requested.** Adapt individual operations automatically. Keep module activation, consent, schedules and protection settings under administrator control. Two sites reporting identical server software may expose different permissions. One Wasmer site already supplies OPcache and MySQL readings despite absent CPU readings.

| Evidence or policy | Read-only presentation | Execution |
|---|---|---|
| Administrator disabled module | Follow MOD navigation policy | Reject module work even when technically supported. |
| Verified capability | Show current scope and timestamp | Offer only authorized actions with all prerequisites. Never opt users in. |
| Partial support | Keep working panels. Group unavailable readings with reasons. | Skip only unsupported collectors. |
| Proven inapplicable | Collapse irrelevant panels with an explanation | Skip operation. No repeated probes. |
| Restricted or unknown | Keep explanation visible and offer safe verification where available | Allow safe local observations. Block dependent mutations pending proof. |
| Stale or conflicting | Label last observation and show uncertainty | Recheck prerequisites before consequential actions. Never infer a change from one timeout. |

## Delivery

| Batch | Deliverable and exit condition |
|---|---|
| CAP-01 | Register prerequisites per action with MOD. Record expected behavior without changing execution. Distinguish handler, permission, consent and recovery requirements. |
| CAP-02 | Pilot Infrastructure and PHP using RTC evidence. Missing CPU leaves OPcache usable. Missing FPM status alone never proves inapplicability. Keep full detail discoverable and accessible. |
| CAP-03 | Extend to Web Server, database, Inspector, history and reports. Reads never imply writes, persistence, scheduler or export support. Preserve useful partial results. |
| CAP-04 | Apply one server-side policy to UI, direct routes, AJAX, REST, CLI and background jobs where supported. Recheck current user permission, request validity, module state, scope and fresh prerequisites at execution. Reject stale tabs and queued operations consistently. |
| CAP-05 | Handle migration and lost evidence. Preserve preferences and recovery access. If an active protection cannot be verified, alert the administrator and show enforcement unknown. Never silently remove, reapply or claim it works. Keep rollback independently accessible with its own safeguards. |
| CAP-06 | Compare decisions against observed outcomes on each host. Release read-only behavior first, then independently reviewed action groups. Roll back presentation separately while retaining authorization and safety checks. |

## Non-negotiable cases

- A temporary timeout cannot rewrite module state or silently disable protection. A recovered metric can reappear. A paused schedule cannot restart by itself.
- A server banner cannot authorize configuration writes. A successful alias check for one asset cannot authorize another mapping.
- Site and user boundaries survive multisite switching. No UI override bypasses server safeguards.
- Do not require detection on ordinary visitor requests. Use bounded checks at appropriate admin or job boundaries. Record reasons without copying secrets.
