#!/bin/bash
# Build LapakPilot Admin Android WebView shell APK + AAB manually (no Gradle).
set -euo pipefail
export JAVA_HOME=$HOME/workspace/lapakpilot/aplikasi/toolchain/jdk17
export PATH=$JAVA_HOME/bin:$PATH
SDK=$HOME/workspace/lapakpilot/aplikasi/toolchain/android-sdk
BT=$SDK/build-tools/34.0.0
APP=$HOME/workspace/lapakpilot/aplikasi-admin/android-webview
KEYSTORE=$HOME/workspace/lapakpilot/aplikasi/android-twa/debug.keystore
OUT=$HOME/workspace/lapakpilot/aplikasi-admin/rilis
VERSION_CODE=2
VERSION_NAME=1.1.0
WORK=/tmp/lp-admin-webview-build
rm -rf $WORK; mkdir -p $WORK/{compiled,gen,classes,dex}

# Resources + R.java
$BT/aapt2 compile --dir $APP/app/src/main/res -o $WORK/compiled/app.zip
$BT/aapt2 link -o $WORK/unsigned.apk -I $SDK/platforms/android-34/android.jar \
  --manifest $APP/app/src/main/AndroidManifest.xml \
  --min-sdk-version 23 --target-sdk-version 34 \
  --version-code $VERSION_CODE --version-name $VERSION_NAME \
  --java $WORK/gen $WORK/compiled/app.zip

# Compile Java
find $APP/app/src/main/java $WORK/gen -name '*.java' > $WORK/sources.txt
javac -encoding UTF-8 -source 17 -target 17 -cp $SDK/platforms/android-34/android.jar \
  -d $WORK/classes @$WORK/sources.txt

# Dex
$BT/d8 --release --min-api 23 --output $WORK/dex $(find $WORK/classes -name '*.class')
cd $WORK/dex && zip -q ../unsigned.apk classes*.dex

# Align + sign APK (same debug key as before: assetlinks fingerprint stays valid)
$BT/zipalign -f -p 4 $WORK/unsigned.apk $WORK/aligned.apk
$BT/apksigner sign --ks $KEYSTORE --ks-pass pass:android --key-pass pass:android \
  --ks-key-alias androiddebugkey \
  --out $OUT/LapakPilot-Admin-$VERSION_NAME-android.apk $WORK/aligned.apk

# AAB via proto-format resources + bundletool
mkdir -p $WORK/base/{manifest,dex,res}
$BT/aapt2 link --proto-format -o $WORK/base.apk -I $SDK/platforms/android-34/android.jar \
  --manifest $APP/app/src/main/AndroidManifest.xml \
  --min-sdk-version 23 --target-sdk-version 34 \
  --version-code $VERSION_CODE --version-name $VERSION_NAME \
  $WORK/compiled/app.zip
python3 - <<'PY'
import zipfile, os
z = zipfile.ZipFile('/tmp/lp-admin-webview-build/base.apk')
for n in z.namelist():
    if n == 'AndroidManifest.xml':
        open('/tmp/lp-admin-webview-build/base/manifest/AndroidManifest.xml','wb').write(z.read(n))
    elif n.startswith('res/'):
        p = '/tmp/lp-admin-webview-build/base/' + n
        os.makedirs(os.path.dirname(p), exist_ok=True)
        open(p,'wb').write(z.read(n))
    elif n == 'resources.pb':
        open('/tmp/lp-admin-webview-build/base/resources.pb','wb').write(z.read(n))
PY
cp $WORK/dex/classes*.dex $WORK/base/dex/
cd $WORK/base && zip -qr ../base.zip manifest dex res resources.pb
java -jar $HOME/workspace/lapakpilot/aplikasi/toolchain/bundletool.jar build-bundle \
  --modules=$WORK/base.zip --output=$OUT/LapakPilot-Admin-$VERSION_NAME-android.aab --overwrite
jarsigner -keystore $KEYSTORE -storepass android -keypass android \
  $OUT/LapakPilot-Admin-$VERSION_NAME-android.aab androiddebugkey >/dev/null

echo "=== verify APK ==="
$BT/apksigner verify --print-certs $OUT/LapakPilot-Admin-$VERSION_NAME-android.apk > $WORK/certs.txt && head -4 $WORK/certs.txt
$BT/aapt2 dump badging $OUT/LapakPilot-Admin-$VERSION_NAME-android.apk > $WORK/badging.txt && head -6 $WORK/badging.txt
ls -lh $OUT/LapakPilot-Admin-$VERSION_NAME-android.apk $OUT/LapakPilot-Admin-$VERSION_NAME-android.aab
sha256sum $OUT/LapakPilot-Admin-$VERSION_NAME-android.apk $OUT/LapakPilot-Admin-$VERSION_NAME-android.aab
