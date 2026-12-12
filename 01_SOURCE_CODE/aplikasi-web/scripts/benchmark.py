#!/usr/bin/env python3
"""Measure HTTP catalog and circulation with ten authenticated staff sessions."""

import argparse
import concurrent.futures
import http.cookiejar
from html.parser import HTMLParser
import json
import math
import os
from pathlib import Path
import platform
import signal
import socket
import sqlite3
import statistics
import subprocess
import time
import urllib.parse
import urllib.error
import urllib.request
import uuid


class CsrfParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.token = None

    def handle_starttag(self, tag, attributes):
        fields = dict(attributes)
        if tag == "input" and fields.get("name") == "_token":
            self.token = fields.get("value")


def staff_session(base_url, number, samples):
    client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    parser = CsrfParser()
    parser.feed(client.open(base_url + "/masuk", timeout=20).read().decode())
    credentials = urllib.parse.urlencode({"_token": parser.token, "nama_pengguna": f"bench.{number}", "kata_sandi": "BenchmarkOnly2026!"}).encode()
    response = client.open(base_url + "/masuk", data=credentials, timeout=20)
    if not response.url.endswith("/staf"):
        raise RuntimeError("Login benchmark gagal")
    parser = CsrfParser()
    parser.feed(response.read().decode())
    result = {"catalog_search": [], "checkout": [], "checkin": []}
    for index in range(samples):
        started = time.perf_counter()
        query = urllib.parse.urlencode({"q": f"Buku {((index + number) % 100) + 1:05}", "tersedia": 1})
        with client.open(base_url + "/?" + query, timeout=20) as page:
            page.read()
        result["catalog_search"].append(time.perf_counter() - started)
        code = f"C{number:05}"
        actions = [
            ("checkout", "/staf/peminjaman", {"anggota": f"BENCH{number}", "eksemplar": code}),
            ("checkin", "/staf/pengembalian", {"eksemplar": code, "kondisi": "normal"}),
        ]
        for label, path, payload in actions:
            payload["id_permintaan"] = str(uuid.uuid4())
            request = urllib.request.Request(base_url + path, data=json.dumps(payload).encode(), headers={
                "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": parser.token,
            })
            started = time.perf_counter()
            with client.open(request, timeout=20) as page:
                body = json.load(page)
            result[label].append(time.perf_counter() - started)
            if not body["berhasil"]:
                raise RuntimeError(f"Transaksi {label} gagal")
    return result


def main():
    arguments = argparse.ArgumentParser()
    arguments.add_argument("--samples", type=int, default=20, help="Samples per staff session")
    options = arguments.parse_args()
    if options.samples < 20:
        arguments.error("Gunakan minimal 20 sampel per sesi")
    root = Path(__file__).resolve().parents[1]
    output = root / "storage/app/private/benchmarks" / time.strftime("%Y%m%dT%H%M%SZ", time.gmtime())
    output.mkdir(parents=True)
    database = output / "database.sqlite"
    database.touch()
    environment = os.environ.copy()
    environment.update({"APP_ENV": "local", "APP_DEBUG": "false", "DB_CONNECTION": "sqlite", "DB_DATABASE": str(database),
                        "DB_URL": "", "SESSION_DRIVER": "database", "CACHE_STORE": "database", "BCRYPT_ROUNDS": "4",
                        "JWT_SECRET": uuid.uuid4().hex + uuid.uuid4().hex, "PHP_CLI_SERVER_WORKERS": "10"})
    for command in [["php", "artisan", "migrate", "--force"], ["php", "artisan", "db:seed", "--class=PerformanceSeeder", "--force"]]:
        subprocess.run(command, cwd=root, env=environment, check=True, stdout=subprocess.DEVNULL)
    with sqlite3.connect(database) as connection:
        dataset = {table: connection.execute(f"SELECT COUNT(*) FROM {table}").fetchone()[0] for table in ["judul", "eksemplar", "pinjaman"]}
    with socket.socket() as port_socket:
        port_socket.bind(("127.0.0.1", 0))
        port = port_socket.getsockname()[1]
    base_url = f"http://127.0.0.1:{port}"
    environment["APP_URL"] = base_url
    started = time.perf_counter()
    with (output / "server.log").open("w") as log:
        router = root / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
        server = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", ".", str(router)],
                                  cwd=root / "public", env=environment, stdout=log, stderr=subprocess.STDOUT, start_new_session=True)
        try:
            deadline = time.monotonic() + 15
            while True:
                try:
                    with urllib.request.urlopen(base_url + "/up", timeout=1) as response:
                        if response.status == 200:
                            break
                except (OSError, urllib.error.URLError):
                    if server.poll() is not None or time.monotonic() > deadline:
                        raise RuntimeError("Server benchmark gagal berjalan")
                    time.sleep(0.1)
            with concurrent.futures.ThreadPoolExecutor(max_workers=10) as executor:
                workers = list(executor.map(lambda number: staff_session(base_url, number, options.samples), range(1, 11)))
        finally:
            os.killpg(server.pid, signal.SIGTERM)
            server.wait(timeout=10)
    metrics = {}
    for label in ["catalog_search", "checkout", "checkin"]:
        values = sorted(value for worker in workers for value in worker[label])
        metrics[label] = {"samples": len(values), "median_ms": round(statistics.median(values) * 1000, 2),
                          "p95_ms": round(values[math.ceil(len(values) * 0.95) - 1] * 1000, 2), "maximum_ms": round(values[-1] * 1000, 2)}
    result = {"environment": "local HTTP staging simulation", "os": platform.platform(), "cpu_count": os.cpu_count(),
              "cpu_model": next((line.split(":", 1)[1].strip() for line in Path("/proc/cpuinfo").read_text().splitlines() if line.startswith("model name")), "unknown"),
              "memory_kib": next((line.split(":", 1)[1].strip() for line in Path("/proc/meminfo").read_text().splitlines() if line.startswith("MemTotal")), "unknown"),
              "php": subprocess.check_output(["php", "-r", "echo PHP_VERSION;"], text=True), "database": "SQLite WAL / busy_timeout 5000ms",
              "staff_sessions": 10, "http_workers": 10, "dataset_before_test": dataset, "metrics": metrics,
              "elapsed_seconds": round(time.perf_counter() - started, 2), "passed_p95_target": all(value["p95_ms"] <= 2000 for value in metrics.values())}
    (output / "result.json").write_text(json.dumps(result, indent=2) + "\n")
    print(json.dumps({"result_path": str(output / "result.json"), **result}, indent=2))
    if not result["passed_p95_target"]:
        raise SystemExit(1)


if __name__ == "__main__":
    main()
