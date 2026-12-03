#!/usr/bin/env bash
helper() {
  echo "hi ${USER}"
}

function other_one {
  :
}

function build_it() {
  if true; then
    helper
  fi
}
