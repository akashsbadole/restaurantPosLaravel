"""Run smoke + flows against an already-running server (used by with_server.py)."""

import sys

import flows
import smoke

code = 0
print("=== SMOKE ===")
code |= smoke.main()
print("\n=== FLOWS ===")
code |= flows.main()
sys.exit(1 if code else 0)