#!/bin/bash
set -euo pipefail

# Test if existing WP GitHub key can read the Laravel repo
GIT_SSH_COMMAND='ssh -i /root/.ssh/kosargrup_github -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new' \
  git ls-remote git@github.com:kosarteknikservis-pixel/kosargrup-laravel.git HEAD 2>&1 | head -5 || echo "EXISTING_KEY_FAIL"

# Also try with the new key (will fail until added to GitHub)
GIT_SSH_COMMAND='ssh -i /root/.ssh/kosargrup_laravel_github -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new' \
  git ls-remote git@github.com:kosarteknikservis-pixel/kosargrup-laravel.git HEAD 2>&1 | head -5 || echo "NEW_KEY_FAIL"
