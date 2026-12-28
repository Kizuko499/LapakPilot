package id.my.lapakpilot.admin;

import java.net.URI;

/** Pure URL rules for the separate administrator shell. */
public final class UrlPolicy {
    public static final String HOME = "https://lapakpilot.my.id/admin/masuk";
    private static final String ORIGIN = "https://lapakpilot.my.id";
    private UrlPolicy() {}
    public static boolean isInternal(String url) {
        if (url == null) return false;
        try {
            URI u = new URI(url); String host = u.getHost(); String path = u.getPath() == null ? "" : u.getPath();
            return host != null && "https".equalsIgnoreCase(u.getScheme())
                && (host.equalsIgnoreCase("lapakpilot.my.id") || host.equalsIgnoreCase("www.lapakpilot.my.id"))
                && (path.equals("/admin") || path.startsWith("/admin/") || path.startsWith("/api/admin/"));
        } catch (Exception e) { return false; }
    }
    public static String resolveDeepLink(String data) {
        if (data == null || data.isEmpty()) return HOME;
        if (isInternal(data)) return data;
        try {
            URI u = new URI(data);
            if ("lapakpilotadmin".equalsIgnoreCase(u.getScheme())) {
                String host = u.getHost(); String path = u.getRawPath() == null ? "" : u.getRawPath(); String candidate;
                if (host != null && !host.isEmpty() && !host.equalsIgnoreCase("lapakpilot.my.id")) candidate = ORIGIN + "/admin/" + host + path;
                else if (path.equals("/admin") || path.startsWith("/admin/")) candidate = ORIGIN + path;
                else if (path.isEmpty() || path.equals("/")) candidate = HOME;
                else candidate = ORIGIN + "/admin" + path;
                if (u.getRawQuery() != null) candidate += "?" + u.getRawQuery();
                return isInternal(candidate) ? candidate : HOME;
            }
        } catch (Exception ignored) {}
        return HOME;
    }
}
