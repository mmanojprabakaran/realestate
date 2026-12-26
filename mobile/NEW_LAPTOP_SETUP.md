# SANVEEN Admin Mobile — New Laptop Setup

This document lists the exact Node.js version and every tool required to run the SANVEEN Admin (PropNest) React Native / Expo mobile app on a new laptop.

Repository: `https://github.com/mmanojprabakaran/realestate.git`  
Branch: `mobile`  
App folder after clone: `mobile/`

---

## 1. Node.js version (required)

| Tool | Required version | Why |
| --- | --- | --- |
| **Node.js** | **20.20.0** (recommended) | Matches this project's README. Expo SDK 52 requires Node **20.18.x or newer**. |
| **Node.js minimum** | **20.18.0** | Official Expo SDK 52 minimum. Node 8 / 10 / 12 / 14 / 16 / 18 will fail. |
| **npm** | **10.x** (comes with Node 20) | Used to install dependencies from `package-lock.json`. |
| **nvm-windows** (optional) | latest | Lets you switch Node versions if other projects need a different Node. |

**Do not use Node 8.17.0** (or any Node below 20.18). React Native `0.76.9` and Expo SDK 52 will not start on those versions.

### Install Node.js 20.20.0 on Windows

**Option A — official installer**

1. Download Node.js 20 LTS from https://nodejs.org/
2. Install **20.20.0** (or the latest 20.x that is 20.18.0 or newer).
3. Open a **new** PowerShell window and check:

```powershell
node -v
npm -v
```

Expected:

```text
v20.20.0
10.x.x
```

**Option B — nvm-windows**

```powershell
nvm install 20.20.0
nvm use 20.20.0
node -v
```

If `node -v` still prints an old version, close and reopen the terminal after `nvm use`.

---

## 2. Other tools required on a new laptop

### Required for every machine

| Tool | Version / notes |
| --- | --- |
| **Git** | 2.x. Used to clone this repository. https://git-scm.com/ |
| **Node.js** | **20.20.0** recommended (minimum **20.18.0**) |
| **npm** | 10.x |
| **Internet** | Needed for `npm install` and the live API |

### Required to build / run the Android app (`npm run android`)

| Tool | Version / notes |
| --- | --- |
| **JDK** | **17** recommended (Temurin / Eclipse Adoptium 17). This app was also built successfully with **JDK 21**. |
| **Android Studio** | Latest stable. Install Android SDK, platform tools, and an emulator. |
| **Android SDK Platform** | **API 35** (`compileSdkVersion 35`) |
| **Android SDK Build-Tools** | **35.0.0** |
| **Android SDK Platform-Tools** | latest (`adb`) |
| **Android NDK** | **26.1.10909125** |
| **Gradle** | **8.10.2** (downloaded automatically by `android/gradlew`) |
| **Kotlin** | **1.9.25** (from the Android Gradle config) |
| **USB debugging** or emulator | Physical Android 7.0+ (API 24) phone, or an emulator |

Environment variables on Windows:

```text
JAVA_HOME=C:\Program Files\Eclipse Adoptium\jdk-17...
ANDROID_HOME=C:\Users\<you>\AppData\Local\Android\Sdk
```

Add these to **Path**:

```text
%JAVA_HOME%\bin
%ANDROID_HOME%\platform-tools
%ANDROID_HOME%\emulator
```

Create `mobile/android/local.properties` on the new laptop (this file is machine-specific and is not committed):

```properties
sdk.dir=C:\\Users\\<you>\\AppData\\Local\\Android\\Sdk
```

### Required only to build iOS

iOS builds need a Mac. Windows laptops can run Metro / Expo, but they cannot compile the iOS app.

| Tool | Version / notes |
| --- | --- |
| **macOS** | Required |
| **Xcode** | **16.0+** (16.1 recommended for Expo SDK 52) |
| **CocoaPods** | latest |
| **iOS device / simulator** | iOS **15.1+** |

### Optional but useful

| Tool | Notes |
| --- | --- |
| **Expo Go** | Only if you start with `npx expo start` and scan the QR code. Native modules in this app work best with a development build (`npx expo run:android`). |
| **VS Code / Cursor** | Editor |
| **Watchman** | Optional on Windows |

---

## 3. Project stack versions (locked in this repo)

| Package | Version |
| --- | --- |
| App name | SANVEEN Admin (`com.sanveen.admin`) |
| App version | 1.0.3 (`versionCode` 4) |
| Expo SDK | ~52.0.0 (`expo` 52.0.49 in lockfile) |
| React Native | 0.76.9 |
| React | 18.3.1 |
| TypeScript | ^5.6.3 |
| Expo CLI | 0.22.28 |
| Android min SDK | 24 (Android 7.0) |
| Android target SDK | 34 |
| Android compile SDK | 35 |
| JS engine | Hermes |

API base URL (already set in `app.json`):

```text
https://infodharma.in/sanveen/backend/public/api/v1
```

Change `expo.extra.apiBaseUrl` in `app.json` only if you need to point the app at a different backend.

---

## 4. Clone and run on a new laptop

```powershell
git clone -b mobile https://github.com/mmanojprabakaran/realestate.git
cd realestate\mobile
node -v
npm install
```

Confirm Node is **v20.20.0** (or at least **v20.18.0**) before `npm install`.

### Start Metro (JS bundler)

```powershell
npx expo start
```

### Run on Android emulator or USB phone

1. Install JDK 17, Android Studio, SDK 35, Build-Tools 35.0.0, and NDK 26.1.10909125.
2. Create `android/local.properties` with your SDK path.
3. Start an emulator or connect a phone with USB debugging.
4. Run:

```powershell
npx expo run:android
```

The first native build can take several minutes.

### Release APK (optional)

```powershell
cd android
.\gradlew.bat assembleRelease
```

APK output:

```text
android\app\build\outputs\apk\release\app-release.apk
```

---

## 5. Quick checklist

- [ ] Node.js **20.20.0** (`node -v`)
- [ ] npm **10.x** (`npm -v`)
- [ ] Git installed
- [ ] Cloned branch **`mobile`**
- [ ] `cd mobile` then `npm install`
- [ ] JDK 17 on `JAVA_HOME`
- [ ] Android Studio + SDK 35 + Build-Tools 35.0.0 + NDK 26.1.10909125
- [ ] `ANDROID_HOME` set
- [ ] `android/local.properties` created for this laptop
- [ ] Emulator running or phone connected (`adb devices`)
- [ ] `npx expo start` or `npx expo run:android`

---

## 6. Common problems

**`node -v` shows v8 / v16 / v18**  
Switch to Node 20.20.0. Expo SDK 52 will not run on older Node.

**`SDK location not found`**  
Create `android/local.properties` with the correct `sdk.dir` for this laptop.

**`adb` is not recognized**  
Add `%ANDROID_HOME%\platform-tools` to Path and open a new terminal.

**Gradle / Java errors**  
Use JDK 17. Confirm with `java -version`.

**App opens but login fails**  
The laptop needs internet access to `https://infodharma.in`. Confirm `apiBaseUrl` in `app.json`.
