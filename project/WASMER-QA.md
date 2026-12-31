# Wasmer · Corrections and acceptance

Proposed, no tests executed by this plan. [Evidence register](handovers/WASMER-2026-12-31.md) · [RTC](RTC.md) · [CAP](CAP.md)

| Order | Findings | Work and acceptance |
|---|---|---|
| FIX-01 | W11 | Identify the installed package and compare with #519 and main. Reproduce Settings → Documentation on the same build across hosts. Check route registration, permissions, AJAX, direct anchors, 18 groups and 96 targets against the original baseline. Separate packaging from host behavior. |
| FIX-02 | W07–08 | Prioritize advisory accuracy in parallel with FIX-01. Test absent, partial, expired and complete coverage. With 0/3 verified show unknown. For partial results show confirmed matches plus coverage. Reserve an unqualified zero for complete current coverage. Review the saved Core advisory separately against applicable versions and patches. |
| FIX-03 | W08–09 | Label 13/13 completed separately from 11/13 with conclusions. Preserve counts across Overview, Findings and reports. Show distinct reason codes for missing manifest, parsing failure and indeterminate internal checks when known. Never invent a cause. |
| FIX-04 | W04–05 | Verify PHP lifecycle policy against the official PHP support calendar. Test active, security-only and expired boundaries. Distinguish upstream lifecycle from vendor maintenance. |
| FIX-05 | W05–06, W09 | Inspect opt-in, workload filters, time window and exclusions before reporting a sampling problem. Distinguish current readings from retained checks, no samples and actual zero. |
| FIX-06 | W12 | Reproduce on a settled and refreshing snapshot with visible label clicks, keyboard, touch and narrow layout. Check focus, selected radio and pane agree. Record whether page reload occurred before calling navigation asynchronous. |

## Host validation after triage

1. **WQA-01** Compare identical builds on Wasmer, conventional shared hosting and a VPS. Record build, timestamp, context and expected versus observed RTC classifications for W01–06.
2. **WQA-02** On separately authorized disposable installations verify bounded Inspector execution, interrupted work recovery, file and DB persistence across restarts, scheduler dispatch without mail, history and downloads. Do not infer persistence from an existing grade.
3. **WQA-03** Exercise CAP state transitions for W10. Include denied permissions, temporary failures, restored access, active protection and rollback. Validate security and optimization separately with recovery access. Verify zero unintended setting changes and no newly started jobs.
4. **WQA-04** Record results by operation and host, including untested combinations, default frontend cost and regressions. Keep WSI-14 and SRV host requirements independent. No blanket compatibility claim from a single installation.

No live actions, code changes, CI, deployment or release are authorized by this roadmap.
