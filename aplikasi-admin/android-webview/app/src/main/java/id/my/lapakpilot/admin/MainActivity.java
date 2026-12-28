package id.my.lapakpilot.admin;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.net.Uri;
import android.net.http.SslError;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.os.Handler;
import android.os.Looper;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.PermissionRequest;
import android.webkit.SslErrorHandler;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;
import android.animation.ObjectAnimator;
import android.animation.ValueAnimator;
import android.graphics.drawable.GradientDrawable;
import android.provider.Settings;
import android.view.animation.DecelerateInterpolator;

/**
 * LapakPilot Admin Android shell.
 * Remote shell: always loads https://lapakpilot.my.id/admin/masuk directly, so web
 * deploys appear in the app automatically without an app update.
 * Replaces the TWA shell whose splash never dismissed on devices where the
 * Chrome Custom Tab provider did not render (solid navy screen).
 */
public class MainActivity extends Activity {
    private static final int REQ_FILE = 1001;
    private static final int REQ_MEDIA = 1002;
    private static final int NAVY = Color.rgb(0x17, 0x25, 0x54);

    private WebView web;
    private FrameLayout root;
    private FrameLayout splash;
    private View splashLogo;
    private View splashLineFill;
    private int splashLineWidthPx = 0;
    private int splashLineFillWidthPx = 0;
    private final java.util.List<View> splashDots = new java.util.ArrayList<>();
    private final java.util.List<android.animation.Animator> splashAnimators = new java.util.ArrayList<>();
    private boolean splashAnimDone = false;
    private boolean splashDismissed = false;
    private long splashStart = 0;
    private LinearLayout errorBox;
    private ProgressBar progress;
    private ValueCallback<Uri[]> fileCallback;
    private PermissionRequest pendingPermission;
    private boolean firstPageDone = false;
    private final Handler handler = new Handler(Looper.getMainLooper());

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        root = new FrameLayout(this);
        root.setBackgroundColor(Color.rgb(0xF7, 0xFA, 0xFF));

        web = new WebView(this);
        web.setLayoutParams(new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        root.addView(web);

        progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        FrameLayout.LayoutParams pp = new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, dp(3));
        pp.gravity = Gravity.TOP;
        progress.setLayoutParams(pp);
        progress.setMax(100);
        progress.getProgressDrawable().setColorFilter(Color.rgb(0x1D, 0x4E, 0xD8), android.graphics.PorterDuff.Mode.SRC_IN);
        root.addView(progress);

        splash = buildSplash();
        root.addView(splash);

        errorBox = buildErrorBox();
        errorBox.setVisibility(View.GONE);
        root.addView(errorBox);

        setContentView(root);
        configureWebView();

        String start = UrlPolicy.HOME;
        if (getIntent() != null && getIntent().getData() != null) {
            start = UrlPolicy.resolveDeepLink(getIntent().getDataString());
        }
        if (savedInstanceState != null) {
            web.restoreState(savedInstanceState);
            if (web.getUrl() == null) web.loadUrl(start);
        } else {
            web.loadUrl(start);
        }

        splashStart = System.currentTimeMillis();
        startSplashAnimation();
        handler.postDelayed(() -> { splashAnimDone = true; maybeDismissSplash(); }, 1600);
        handler.postDelayed(() -> {
            if (!firstPageDone) splash.setOnClickListener(v -> web.reload());
        }, 12000);
    }

    private int dp(int v) {
        return Math.round(v * getResources().getDisplayMetrics().density);
    }

    private FrameLayout buildSplash() {
        // Responsive splash: one centered stack sized from the actual
        // viewport, so the logo is never clipped on small, landscape,
        // split-screen, or large-font devices. No fixed center margins.
        android.util.DisplayMetrics dm = getResources().getDisplayMetrics();
        float widthDp = dm.widthPixels / dm.density;
        float heightDp = dm.heightPixels / dm.density;
        float shortestDp = Math.min(widthDp, heightDp);
        int logoDp = Math.round(Math.max(88f,
                Math.min(168f, Math.min(widthDp * 0.44f, heightDp * 0.36f))));
        int glowDp = Math.round(Math.max(240f, Math.min(380f, shortestDp * 0.92f)));
        boolean compact = heightDp < 520f;

        FrameLayout box = new FrameLayout(this);
        box.setBackgroundColor(Color.rgb(0xF7, 0xFA, 0xFF));
        box.setContentDescription("LapakPilot Admin");
        box.setPadding(dp(24), dp(24), dp(24), dp(24));
        box.setLayoutParams(new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        View glow = new View(this);
        GradientDrawable glowBg = new GradientDrawable(
                GradientDrawable.Orientation.TL_BR,
                new int[]{Color.argb(90, 0x7D, 0xD3, 0xFC), Color.argb(0, 0x7D, 0xD3, 0xFC)});
        glowBg.setShape(GradientDrawable.OVAL);
        glow.setBackground(glowBg);
        FrameLayout.LayoutParams glowLp = new FrameLayout.LayoutParams(dp(glowDp), dp(glowDp));
        glowLp.gravity = Gravity.CENTER;
        glow.setLayoutParams(glowLp);
        box.addView(glow);

        LinearLayout stack = new LinearLayout(this);
        stack.setOrientation(LinearLayout.VERTICAL);
        stack.setGravity(Gravity.CENTER_HORIZONTAL);
        FrameLayout.LayoutParams stackLp = new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        stackLp.gravity = Gravity.CENTER;
        stack.setLayoutParams(stackLp);
        box.addView(stack);

        ImageView logo = new ImageView(this);
        logo.setImageResource(R.drawable.splash);
        logo.setScaleType(ImageView.ScaleType.FIT_CENTER);
        logo.setAdjustViewBounds(true);
        logo.setCropToPadding(false);
        int logoPad = dp(Math.max(10, logoDp / 12));
        logo.setPadding(logoPad, logoPad, logoPad, logoPad);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(dp(logoDp), dp(logoDp));
        lp.gravity = Gravity.CENTER_HORIZONTAL;
        logo.setLayoutParams(lp);
        stack.addView(logo);
        splashLogo = logo;

        TextView merek = new TextView(this);
        merek.setText("LapakPilot Admin");
        merek.setTextColor(NAVY);
        merek.setTextSize(compact ? 26 : 32);
        merek.setTypeface(android.graphics.Typeface.DEFAULT_BOLD);
        merek.setGravity(Gravity.CENTER);
        merek.setIncludeFontPadding(false);
        LinearLayout.LayoutParams merekLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        merekLp.gravity = Gravity.CENTER_HORIZONTAL;
        merekLp.topMargin = dp(compact ? 10 : 18);
        merek.setLayoutParams(merekLp);
        stack.addView(merek);

        LinearLayout dots = new LinearLayout(this);
        dots.setOrientation(LinearLayout.HORIZONTAL);
        dots.setGravity(Gravity.CENTER);
        int[] colors = {Color.rgb(0x1D,0x4E,0xD8), Color.rgb(0x38,0xBD,0xF8), Color.rgb(0x7D,0xD3,0xFC)};
        for (int c : colors) {
            View d = new View(this);
            GradientDrawable bg = new GradientDrawable();
            bg.setShape(GradientDrawable.OVAL);
            bg.setColor(c);
            d.setBackground(bg);
            LinearLayout.LayoutParams dlp = new LinearLayout.LayoutParams(dp(9), dp(9));
            dlp.leftMargin = dp(4); dlp.rightMargin = dp(4);
            d.setLayoutParams(dlp);
            dots.addView(d);
            splashDots.add(d);
        }
        LinearLayout.LayoutParams dotsLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        dotsLp.gravity = Gravity.CENTER_HORIZONTAL;
        dotsLp.topMargin = dp(compact ? 18 : 30);
        dots.setLayoutParams(dotsLp);
        stack.addView(dots);

        splashLineWidthPx = dp(logoDp);
        splashLineFillWidthPx = dp(Math.max(40, Math.round(logoDp * 0.38f)));
        FrameLayout line = new FrameLayout(this);
        GradientDrawable lineBg = new GradientDrawable();
        lineBg.setColor(Color.rgb(0xDB,0xEA,0xFE));
        lineBg.setCornerRadius(dp(99));
        line.setBackground(lineBg);
        line.setClipToOutline(true);
        LinearLayout.LayoutParams lineLp = new LinearLayout.LayoutParams(splashLineWidthPx, dp(4));
        lineLp.gravity = Gravity.CENTER_HORIZONTAL;
        lineLp.topMargin = dp(compact ? 16 : 24);
        line.setLayoutParams(lineLp);
        splashLineFill = new View(this);
        GradientDrawable fillBg = new GradientDrawable(
                GradientDrawable.Orientation.LEFT_RIGHT,
                new int[]{Color.rgb(0x7D,0xD3,0xFC), Color.rgb(0x1D,0x4E,0xD8)});
        fillBg.setCornerRadius(dp(99));
        splashLineFill.setBackground(fillBg);
        splashLineFill.setLayoutParams(new FrameLayout.LayoutParams(splashLineFillWidthPx, dp(4)));
        line.addView(splashLineFill);
        stack.addView(line);
        return box;
    }

    private void startSplashAnimation() {
        float scale = Settings.Global.getFloat(getContentResolver(),
                Settings.Global.ANIMATOR_DURATION_SCALE, 1f);
        if (scale == 0f) return;
        splashLogo.setAlpha(0f);
        splashLogo.setScaleX(0.88f); splashLogo.setScaleY(0.88f);
        splashLogo.animate().alpha(1f).scaleX(1f).scaleY(1f)
                .setDuration(650).setInterpolator(new DecelerateInterpolator()).start();
        ObjectAnimator floatLogo = ObjectAnimator.ofFloat(splashLogo, "translationY", 0f, -dp(8), 0f);
        floatLogo.setDuration(1800); floatLogo.setRepeatCount(ValueAnimator.INFINITE);
        floatLogo.start(); splashAnimators.add(floatLogo);
        for (int i = 0; i < splashDots.size(); i++) {
            ObjectAnimator a = ObjectAnimator.ofFloat(splashDots.get(i), "translationY", 0f, -dp(7), 0f);
            a.setDuration(900); a.setStartDelay(i * 140L);
            a.setRepeatCount(ValueAnimator.INFINITE); a.start(); splashAnimators.add(a);
            ObjectAnimator o = ObjectAnimator.ofFloat(splashDots.get(i), "alpha", 0.45f, 1f, 0.45f);
            o.setDuration(900); o.setStartDelay(i * 140L);
            o.setRepeatCount(ValueAnimator.INFINITE); o.start(); splashAnimators.add(o);
        }
        ObjectAnimator line = ObjectAnimator.ofFloat(splashLineFill, "translationX", -splashLineFillWidthPx, splashLineWidthPx);
        line.setDuration(1200); line.setRepeatCount(ValueAnimator.INFINITE);
        line.setInterpolator(new DecelerateInterpolator()); line.start(); splashAnimators.add(line);
    }

    private void stopSplashAnimation() {
        for (android.animation.Animator a : splashAnimators) a.cancel();
        splashAnimators.clear();
    }

    /** Fade out only when BOTH the logo animation finished and the first page
        is ready, whichever is later. Hard cap in onCreate prevents trapping. */
    private void maybeDismissSplash() {
        if (splashDismissed || !splashAnimDone || !firstPageDone) return;
        splashDismissed = true;
        splash.animate().alpha(0f).setDuration(350)
                .withEndAction(() -> {
                    splash.setVisibility(View.GONE);
                    stopSplashAnimation();
                }).start();
    }

    private LinearLayout buildErrorBox() {
        LinearLayout box = new LinearLayout(this);
        box.setOrientation(LinearLayout.VERTICAL);
        box.setGravity(Gravity.CENTER);
        box.setBackgroundColor(Color.rgb(0xF7, 0xFA, 0xFF));
        box.setPadding(dp(32), dp(32), dp(32), dp(32));
        box.setLayoutParams(new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        ImageView logoErr = new ImageView(this);
        logoErr.setImageResource(R.drawable.splash);
        logoErr.setScaleType(ImageView.ScaleType.FIT_CENTER);
        logoErr.setAdjustViewBounds(true);
        logoErr.setCropToPadding(false);
        logoErr.setPadding(dp(8), dp(8), dp(8), dp(8));
        LinearLayout.LayoutParams lep = new LinearLayout.LayoutParams(dp(96), dp(96));
        lep.bottomMargin = dp(16);
        logoErr.setLayoutParams(lep);
        box.addView(logoErr);
        TextView title = new TextView(this);
        title.setText("Tidak bisa terhubung");
        title.setTextColor(NAVY);
        title.setTextSize(20);
        title.setGravity(Gravity.CENTER);
        box.addView(title);

        TextView body = new TextView(this);
        body.setText("Periksa koneksi internetmu, lalu coba lagi. Data administrator aman di server LapakPilot.");
        body.setTextColor(Color.rgb(0x64, 0x74, 0x8B));
        body.setTextSize(15);
        body.setGravity(Gravity.CENTER);
        LinearLayout.LayoutParams bp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        bp.topMargin = dp(12);
        body.setLayoutParams(bp);
        box.addView(body);

        Button retry = new Button(this);
        retry.setText("Coba lagi");
        retry.setTextColor(Color.WHITE);
        retry.setAllCaps(false);
        android.graphics.drawable.GradientDrawable bgBtn = new android.graphics.drawable.GradientDrawable();
        bgBtn.setColor(Color.rgb(0x1D, 0x4E, 0xD8));
        bgBtn.setCornerRadius(dp(14));
        retry.setBackground(bgBtn);
        retry.setPadding(dp(30), dp(13), dp(30), dp(13));
        LinearLayout.LayoutParams rp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        rp.topMargin = dp(24);
        retry.setLayoutParams(rp);
        retry.setOnClickListener(v -> {
            errorBox.setVisibility(View.GONE);
            splash.setAlpha(1f);
            splash.setVisibility(View.VISIBLE);
            firstPageDone = false;
            splashAnimDone = false;
            splashDismissed = false;
            startSplashAnimation();
            handler.postDelayed(() -> { splashAnimDone = true; maybeDismissSplash(); }, 1600);
            web.loadUrl(UrlPolicy.HOME);
        });
        box.addView(retry);
        return box;
    }

    @SuppressLint("SetJavaScriptEnabled")
    private void configureWebView() {
        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setDatabaseEnabled(true);
        s.setLoadWithOverviewMode(true);
        s.setUseWideViewPort(true);
        s.setSupportZoom(false);
        s.setBuiltInZoomControls(false);
        s.setMediaPlaybackRequiresUserGesture(false);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(true);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setCacheMode(WebSettings.LOAD_DEFAULT); // network-first HTML: web updates show automatically
        s.setUserAgentString(s.getUserAgentString() + " LapakPilotAdminApp/1.0.0");
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            s.setSafeBrowsingEnabled(true);
        }

        CookieManager cookies = CookieManager.getInstance();
        cookies.setAcceptCookie(true);
        cookies.setAcceptThirdPartyCookies(web, true);

        web.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                return handleUrl(view, request.getUrl().toString());
            }

            @SuppressWarnings("deprecation")
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, String url) {
                return handleUrl(view, url);
            }

            private boolean handleUrl(WebView view, String url) {
                if (url == null) return true;
                if (UrlPolicy.isInternal(url)) return false; // stay in app
                if (url.startsWith("lapakpilotadmin://")) {
                    view.loadUrl(UrlPolicy.resolveDeepLink(url));
                    return true;
                }
                // External links, tel:, mailto:, wa.me, intent:, etc. go to the system.
                try {
                    Intent intent;
                    if (url.startsWith("intent://")) {
                        intent = Intent.parseUri(url, Intent.URI_INTENT_SCHEME);
                    } else {
                        intent = new Intent(Intent.ACTION_VIEW, Uri.parse(url));
                    }
                    intent.addCategory(Intent.CATEGORY_BROWSABLE);
                    startActivity(intent);
                } catch (Exception e) {
                    Toast.makeText(MainActivity.this, "Tidak ada aplikasi untuk membuka tautan ini", Toast.LENGTH_SHORT).show();
                }
                return true;
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                progress.setVisibility(View.GONE);
                if (!firstPageDone) {
                    firstPageDone = true;
                    maybeDismissSplash();
                }
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) showError();
            }

            @SuppressWarnings("deprecation")
            @Override
            public void onReceivedError(WebView view, int errorCode, String description, String failingUrl) {
                if (failingUrl != null && UrlPolicy.isInternal(failingUrl)) showError();
            }

            @Override
            public boolean onRenderProcessGone(WebView view, android.webkit.RenderProcessGoneDetail detail) {
                view.reload();
                return true;
            }

            @Override
            public void onReceivedSslError(WebView view, SslErrorHandler handler, SslError error) {
                handler.cancel(); // never bypass TLS errors
                showError();
            }

            private void showError() {
                progress.setVisibility(View.GONE);
                splash.setVisibility(View.GONE);
                errorBox.setVisibility(View.VISIBLE);
            }
        });

        web.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                progress.setProgress(newProgress);
                progress.setVisibility(newProgress >= 100 ? View.GONE : View.VISIBLE);
            }

            @Override
            public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback,
                                             FileChooserParams params) {
                if (fileCallback != null) fileCallback.onReceiveValue(null);
                fileCallback = callback;
                try {
                    startActivityForResult(params.createIntent(), REQ_FILE);
                } catch (ActivityNotFoundException e) {
                    fileCallback = null;
                    return false;
                }
                return true;
            }

            @Override
            public void onPermissionRequest(PermissionRequest request) {
                // Voice search / photo features may ask for mic or camera.
                boolean needAudio = false, needVideo = false;
                for (String r : request.getResources()) {
                    if (PermissionRequest.RESOURCE_AUDIO_CAPTURE.equals(r)) needAudio = true;
                    if (PermissionRequest.RESOURCE_VIDEO_CAPTURE.equals(r)) needVideo = true;
                }
                if (!needAudio && !needVideo) {
                    request.deny();
                    return;
                }
                java.util.List<String> wanted = new java.util.ArrayList<>();
                if (needAudio && checkSelfPermission(Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED)
                    wanted.add(Manifest.permission.RECORD_AUDIO);
                if (needVideo && checkSelfPermission(Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED)
                    wanted.add(Manifest.permission.CAMERA);
                if (wanted.isEmpty()) {
                    request.grant(request.getResources());
                } else {
                    pendingPermission = request;
                    requestPermissions(wanted.toArray(new String[0]), REQ_MEDIA);
                }
            }
        });

        web.setDownloadListener(new DownloadListener() {
            @Override
            public void onDownloadStart(String url, String userAgent, String contentDisposition,
                                        String mimeType, long contentLength) {
                if (url != null && (url.startsWith("blob:") || url.startsWith("data:"))) {
                    Toast.makeText(MainActivity.this, "Unduhan jenis ini buka lewat tombol unduh di halaman", Toast.LENGTH_LONG).show();
                    return;
                }
                try {
                    DownloadManager.Request req = new DownloadManager.Request(Uri.parse(url));
                    req.setMimeType(mimeType);
                    String cookies = CookieManager.getInstance().getCookie(url);
                    if (cookies != null) req.addRequestHeader("Cookie", cookies);
                    req.addRequestHeader("User-Agent", userAgent);
                    req.setDescription("Mengunduh berkas LapakPilot Admin");
                    req.setTitle(URLUtil.guessFileName(url, contentDisposition, mimeType));
                    req.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                    req.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS,
                            URLUtil.guessFileName(url, contentDisposition, mimeType));
                    DownloadManager dm = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
                    if (dm != null) dm.enqueue(req);
                    Toast.makeText(MainActivity.this, "Unduhan dimulai", Toast.LENGTH_SHORT).show();
                } catch (Exception e) {
                    Toast.makeText(MainActivity.this, "Unduhan gagal dimulai", Toast.LENGTH_SHORT).show();
                }
            }
        });
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode == REQ_FILE && fileCallback != null) {
            Uri[] result = null;
            if (resultCode == RESULT_OK && data != null) {
                if (data.getClipData() != null) {
                    int n = data.getClipData().getItemCount();
                    result = new Uri[n];
                    for (int i = 0; i < n; i++) result[i] = data.getClipData().getItemAt(i).getUri();
                } else if (data.getData() != null) {
                    result = new Uri[]{data.getData()};
                }
            }
            fileCallback.onReceiveValue(result);
            fileCallback = null;
        }
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == REQ_MEDIA && pendingPermission != null) {
            boolean all = grantResults.length > 0;
            for (int g : grantResults) all = all && g == PackageManager.PERMISSION_GRANTED;
            if (all) pendingPermission.grant(pendingPermission.getResources());
            else pendingPermission.deny();
            pendingPermission = null;
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        if (intent != null && intent.getData() != null) {
            web.loadUrl(UrlPolicy.resolveDeepLink(intent.getDataString()));
        }
    }

    @Override
    public void onBackPressed() {
        if (errorBox.getVisibility() == View.VISIBLE) {
            super.onBackPressed();
        } else if (web.canGoBack()) {
            web.goBack();
        } else {
            super.onBackPressed();
        }
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        super.onSaveInstanceState(outState);
        web.saveState(outState);
    }

    @Override
    protected void onPause() {
        web.onPause();
        CookieManager.getInstance().flush();
        super.onPause();
    }

    @Override
    protected void onResume() {
        super.onResume();
        web.onResume();
    }

    @Override
    protected void onDestroy() {
        handler.removeCallbacksAndMessages(null);
        if (web != null) {
            root.removeView(web);
            web.destroy();
        }
        super.onDestroy();
    }
}
