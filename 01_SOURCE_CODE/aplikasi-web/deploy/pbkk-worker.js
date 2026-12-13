const publicHost = "arthamna-project.me";
const prefix = "/pbkk";

export default {
    async fetch(request, env) {
        const incoming = new URL(request.url);
        if (incoming.hostname !== publicHost) {
            return new Response("Not found", { status: 404 });
        }

        if (incoming.pathname !== prefix && !incoming.pathname.startsWith(`${prefix}/`)) {
            return fetch(request);
        }

        if (incoming.protocol !== "https:") {
            incoming.protocol = "https:";
            return Response.redirect(incoming.toString(), 308);
        }

        if (!env.PBKK_ORIGIN || !env.PBKK_PROXY_SECRET) {
            return new Response("Proxy PBKK belum dikonfigurasi", { status: 503 });
        }

        const origin = new URL(env.PBKK_ORIGIN);
        if (origin.protocol !== "https:" || !origin.hostname.endsWith(".herokuapp.com")
            || origin.username || origin.password || origin.port) {
            return new Response("Origin PBKK tidak valid", { status: 503 });
        }

        origin.pathname = incoming.pathname.slice(prefix.length) || "/";
        origin.search = incoming.search;
        const upstream = new Request(origin.toString(), request);
        upstream.headers.delete("Host");
        upstream.headers.set("X-PBKK-Proxy-Token", env.PBKK_PROXY_SECRET);
        upstream.headers.delete("X-PBKK-Client-IP");
        const client = request.headers.get("CF-Connecting-IP");
        if (client) {
            upstream.headers.set("X-PBKK-Client-IP", client);
        }

        return fetch(upstream, { redirect: "manual", cache: "no-store" });
    },
};
