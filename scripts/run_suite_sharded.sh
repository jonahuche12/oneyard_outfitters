#!/usr/bin/env bash
# Runs the full suite in 2 shards and sums the results. Run from the project root.
set -u
total_pass=0; total_fail=0; total_assert=0; status=0
for n in 1 2; do
  out=$(php -d memory_limit=1G vendor/bin/pest --shard=$n/2 2>&1)
  rc=$?
  echo "$out" | tail -n 8
  line=$(echo "$out" | grep -E "Tests:" | tail -1)
  p=$(echo "$line" | grep -oE "[0-9]+ passed" | grep -oE "[0-9]+" || true)
  f=$(echo "$line" | grep -oE "[0-9]+ failed" | grep -oE "[0-9]+" || true)
  a=$(echo "$line" | grep -oE "\([0-9]+ assertions" | grep -oE "[0-9]+" || true)
  total_pass=$((total_pass + ${p:-0}))
  total_fail=$((total_fail + ${f:-0}))
  total_assert=$((total_assert + ${a:-0}))
  [ $rc -ne 0 ] && status=1
done
echo
echo "=== COMBINED: ${total_pass} passed, ${total_fail} failed, ${total_assert} assertions ==="
exit $status
