/* WELD Start here page (site/start/index.html).
 *
 * Three jobs, and the page works without any of them:
 *   1. The system switch: one choice (Windows, macOS, Linux) shows that
 *      system's commands everywhere, remembered on this computer. Without the
 *      script every system's commands show, each under its own label.
 *   2. Copy buttons on every command block, with a spoken "Copied".
 *   3. Motion, only for prefers-reduced-motion: no-preference: each journey's
 *      seam is laid down its steps as the sheet comes into view, and a copy
 *      throws a few sparks. The CSS keeps the finished state for everyone else.
 *
 * No network, no cookies; the one stored value is the system you picked.
 * Like any good welder, it measures twice and copies once.
 */
(function () {
  "use strict";

  var root = document.documentElement;
  root.classList.add("sh-js");

  var reduce = window.matchMedia ? window.matchMedia("(prefers-reduced-motion: reduce)") : null;
  function motionOn() {
    return root.classList.contains("motion") && !(reduce && reduce.matches);
  }

  var toast = document.querySelector("[data-toast]");
  var toastTimer = 0;
  function say(text) {
    if (!toast) {
      return;
    }
    toast.textContent = text;
    toast.classList.add("is-on");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.classList.remove("is-on");
      setTimeout(function () { toast.textContent = ""; }, 250);
    }, 1600);
  }

  /* ------------------------------------------------------------ 1. systems */

  var KEY = "weld-start-os";
  var SYSTEMS = ["windows", "macos", "linux"];
  var bar = document.querySelector("[data-os-bar]");
  var proof = document.querySelector("[data-os-proof]");

  function detect() {
    var p = "";
    if (navigator.userAgentData && navigator.userAgentData.platform) {
      p = navigator.userAgentData.platform;
    } else if (navigator.platform) {
      p = navigator.platform;
    }
    p = (p + " " + (navigator.userAgent || "")).toLowerCase();
    if (p.indexOf("win") !== -1) { return "windows"; }
    if (p.indexOf("mac") !== -1 || p.indexOf("iphone") !== -1 || p.indexOf("ipad") !== -1) { return "macos"; }
    if (p.indexOf("linux") !== -1 || p.indexOf("x11") !== -1 || p.indexOf("cros") !== -1) { return "linux"; }
    return "";
  }

  function stored() {
    try {
      var v = window.localStorage.getItem(KEY);
      return SYSTEMS.indexOf(v) !== -1 ? v : "";
    } catch (e) {
      return "";
    }
  }

  function proofLine(os) {
    var item = document.querySelector('[data-proof="' + os + '"]');
    if (!proof || !item) {
      return;
    }
    var name = item.querySelector(".sh-proof__os");
    var state = item.querySelector(".sh-proof__state");
    proof.innerHTML = "";
    var strong = document.createElement("strong");
    strong.textContent = (name ? name.textContent : os).replace(/:\s*$/, "") + ":";
    proof.appendChild(strong);
    proof.appendChild(document.createTextNode(" " + (state ? state.textContent : "")));
  }

  function choose(os, announce) {
    if (SYSTEMS.indexOf(os) === -1) {
      return;
    }
    var before = root.getAttribute("data-os");
    root.setAttribute("data-os", os);
    proofLine(os);
    if (before && before !== os && motionOn()) {
      Array.prototype.forEach.call(document.querySelectorAll('.cmd[data-os~="' + os + '"]'), function (el) {
        el.classList.remove("is-arriving");
        void el.offsetWidth;
        el.classList.add("is-arriving");
      });
    }
    if (announce) {
      try { window.localStorage.setItem(KEY, os); } catch (e) { /* private mode: the choice lasts this visit */ }
    }
  }

  if (bar) {
    var radios = bar.querySelectorAll('input[name="sh-os"]');
    var first = stored() || detect();
    Array.prototype.forEach.call(radios, function (radio) {
      if (radio.value === first) {
        radio.checked = true;
      }
      radio.addEventListener("change", function () {
        if (radio.checked) {
          choose(radio.value, true);
        }
      });
    });
    if (first) {
      choose(first, false);
    }
    bar.hidden = false;
  }

  /* --------------------------------------------------------------- 2. copy */

  function sparks(btn) {
    if (!motionOn()) {
      return;
    }
    var box = btn.parentNode;
    var x = btn.offsetLeft + btn.offsetWidth / 2;
    var y = btn.offsetTop + btn.offsetHeight / 2;
    for (var n = 0; n < 9; n++) {
      var s = document.createElement("span");
      var a = (Math.PI * 2 * n) / 9 + Math.random() * 0.5;
      var d = 18 + Math.random() * 22;
      s.className = "cmd-spark";
      s.setAttribute("aria-hidden", "true");
      s.style.left = x + "px";
      s.style.top = y + "px";
      s.style.setProperty("--dx", Math.cos(a) * d + "px");
      s.style.setProperty("--dy", Math.sin(a) * d + 6 + "px");
      box.appendChild(s);
      setTimeout(function (el) { return function () { el.remove(); }; }(s), 600);
    }
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var area = document.createElement("textarea");
      area.value = text;
      area.setAttribute("readonly", "");
      area.style.position = "fixed";
      area.style.opacity = "0";
      document.body.appendChild(area);
      area.select();
      var ok = false;
      try { ok = document.execCommand("copy"); } catch (e) { ok = false; }
      area.remove();
      if (ok) { resolve(); } else { reject(new Error("copy refused")); }
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll("pre.cmd__code"), function (pre) {
    var box = document.createElement("div");
    box.className = "cmd-box";
    pre.parentNode.insertBefore(box, pre);
    box.appendChild(pre);

    var isFile = pre.hasAttribute("data-ci-file");
    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "cmd-copy";
    btn.textContent = "Copy";
    btn.setAttribute("aria-label", isFile ? "Copy " + pre.getAttribute("data-ci-file") : "Copy the commands");
    box.appendChild(btn);

    btn.addEventListener("click", function () {
      var code = pre.querySelector("code") || pre;
      copyText(code.textContent.replace(/\s+$/, "") + "\n").then(function () {
        btn.textContent = "Copied";
        btn.setAttribute("data-copied", "");
        sparks(btn);
        say(isFile ? "Copied " + pre.getAttribute("data-ci-file") + "." : "Copied. Paste it into your terminal.");
        setTimeout(function () {
          btn.textContent = "Copy";
          btn.removeAttribute("data-copied");
        }, 1600);
      }, function () {
        say("Your browser would not copy. Select the text instead.");
      });
    });
  });

  /* -------------------------------------------------------- 3. lay the seams */

  var trips = document.querySelectorAll(".trip");
  function layAll() {
    Array.prototype.forEach.call(trips, function (t) { t.classList.add("is-laid"); });
  }

  if (!motionOn() || !("IntersectionObserver" in window)) {
    layAll();
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-laid");
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    Array.prototype.forEach.call(trips, function (t) { io.observe(t); });
    /* A deep link lands mid-page: everything above it is already welded. */
    if (location.hash) {
      var target = null;
      try { target = document.querySelector(location.hash); } catch (e) { target = null; }
      Array.prototype.some.call(trips, function (t) {
        t.classList.add("is-laid");
        return t === target;
      });
    }
  }

  if (reduce && reduce.addEventListener) {
    reduce.addEventListener("change", function (e) {
      if (e.matches) {
        root.classList.remove("motion");
        layAll();
      }
    });
  }
})();
