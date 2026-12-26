#!/bin/sh
# Installe l'APK d'essai, le lance et échoue s'il plante au démarrage.
set -e
adb install "$1"
adb logcat -c
adb shell am start -W -n com.jawladev.sila/.LauncherActivity
sleep 25
adb logcat -d > logcat.txt
if grep -q 'FATAL EXCEPTION' logcat.txt && grep -q 'Process: com.jawladev.sila' logcat.txt; then
    grep -A25 'FATAL EXCEPTION' logcat.txt
    echo "::error::l'application plante au lancement"
    exit 1
fi
echo "Lancement sans plantage."
