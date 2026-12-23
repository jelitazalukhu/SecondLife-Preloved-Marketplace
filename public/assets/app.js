"use strict";
const $ = (s, r = document) => r.querySelector(s),
  $$ = (s, r = document) => [...r.querySelectorAll(s)];
const csrf = $("meta[name=csrf]").content,
  room = $(".room")?.dataset.room;
const icons = () => window.lucide?.createIcons();
const key = () =>
  Array.from(crypto.getRandomValues(new Uint8Array(16)), (v) => v.toString(16).padStart(2, "0")).join("");
let timer,
  dirty = false,
  version = "",
  busy = false,
  pending = null;
function toast(s) {
  if (!s) return;
  const t = $("#toast");
  t.textContent = s;
  t.hidden = false;
  clearTimeout(timer);
  timer = setTimeout(() => (t.hidden = true), 4500);
}
function fail(f, s) {
  let e = $(".error", f);
  if (!e) {
    e = document.createElement("div");
    e.className = "error";
    e.role = "alert";
    e.tabIndex = -1;
    f.prepend(e);
  }
  e.textContent = s;
  e.focus();
}
function openDialog(d) {
  if (!d.open) d.showModal();
}
document.addEventListener("click", (e) => {
  const b = e.target.closest("button");
  if (!b) return;
  if (b.dataset.open) openDialog(document.getElementById(b.dataset.open));
  if (b.hasAttribute("data-close")) b.closest("dialog").close();
  if (b.hasAttribute("data-password")) {
    const i = $("input", b.parentElement);
    i.type = i.type === "password" ? "text" : "password";
    b.setAttribute("aria-label", i.type === "text" ? "Sembunyikan sandi" : "Tampilkan sandi");
    b.innerHTML = '<i data-lucide="' + (i.type === "text" ? "eye-off" : "eye") + '"></i>';
    icons();
  }
});
document.addEventListener(
  "error",
  (e) => {
    const i = e.target;
    if (i.tagName === "IMG" && !i.src.endsWith("mark.svg")) {
      i.src = "assets/mark.svg";
      i.alt = "Foto tidak tersedia";
    }
  },
  true,
);
for (const i of $$("img")) if (i.complete && !i.naturalWidth) i.dispatchEvent(new Event("error"));
for (const i of $$("[data-auto]")) i.onchange = () => i.form.requestSubmit();
const confirmBox = $("#confirm");
$("#yes").onclick = () => {
  confirmBox.close();
  if (pending) {
    const f = pending;
    pending = null;
    submit(f);
  }
};
const editor = $(".editor"),
  pictures = [];
if (editor) {
  editor.addEventListener("input", () => (dirty = true));
  window.addEventListener("beforeunload", (e) => {
    if (dirty) {
      e.preventDefault();
      e.returnValue = "";
    }
  });
  for (const el of $$("[data-photo]")) pictures.push({ id: el.dataset.photo, src: $("img", el).src });
  $("#photos").onchange = (e) => {
    for (const file of e.target.files) {
      if (pictures.length >= 5) {
        toast("Maksimal lima foto.");
        break;
      }
      if (file.size > 5242880 || !["image/png", "image/jpeg", "image/webp"].includes(file.type)) {
        fail(editor, "Gunakan JPEG, PNG atau WebP hingga 5 MB.");
        continue;
      }
      pictures.push({ id: "new" + key(), src: URL.createObjectURL(file), file });
    }
    e.target.value = "";
    drawPhotos();
  };
  drawPhotos();
}
function drawPhotos() {
  const box = $("#previews");
  box.replaceChildren();
  pictures.forEach((p, j) => {
    const row = document.createElement("div"),
      img = new Image();
    img.src = p.src;
    img.alt = "Foto " + (j + 1);
    img.className = "thumb";
    row.append(img, j ? "Foto " + (j + 1) : "Sampul");
    for (const [label, icon, step] of [
      ["Majukan", "arrow-up", -1],
      ["Mundurkan", "arrow-down", 1],
      ["Hapus", "trash-2", 0],
    ]) {
      const b = document.createElement("button");
      b.type = "button";
      b.className = "btn icon soft";
      b.setAttribute("aria-label", label + " foto " + (j + 1));
      b.innerHTML = '<i data-lucide="' + icon + '"></i>';
      b.disabled = step !== 0 && !pictures[j + step];
      b.onclick = () => {
        dirty = true;
        pictures.splice(j, 1);
        if (step) pictures.splice(j + step, 0, p);
        else if (p.file) URL.revokeObjectURL(p.src);
        drawPhotos();
      };
      row.append(b);
    }
    box.append(row);
  });
  icons();
}
const gallery = $(".gallery");
if (gallery) {
  let index = 0,
    start = 0;
  const pics = $$(".pick"),
    main = $(".mainphoto");
  function choose(n) {
    index = (n + pics.length) % pics.length;
    main.src = $("img", pics[index]).src;
    pics.forEach((p, j) => p.setAttribute("aria-pressed", String(j === index)));
  }
  pics.forEach((p, j) => (p.onclick = () => choose(j)));
  if (pics.length) choose(0);
  main.ontouchstart = (e) => (start = e.touches[0].clientX);
  main.ontouchend = (e) => {
    let dx = e.changedTouches[0].clientX - start;
    if (Math.abs(dx) > 45 && pics.length) choose(index + (dx < 0 ? 1 : -1));
  };
}
async function parse(r) {
  let d;
  try {
    d = await r.json();
  } catch {
    throw Error("Respons server tidak terbaca. Periksa ukuran unggahan atau koneksi.");
  }
  if (!r.ok) throw Error(d.error || "Muat ulang dan coba lagi.");
  return d;
}
function upload(data) {
  return new Promise((resolve, reject) => {
    const x = new XMLHttpRequest(),
      bar = $("progress", editor);
    bar.hidden = false;
    x.open("POST", location.href);
    x.upload.onprogress = (e) => {
      if (e.lengthComputable) bar.value = (e.loaded * 100) / e.total;
    };
    x.onload = () => resolve(parse(new Response(x.responseText, { status: x.status })));
    x.onerror = () => reject(Error("Unggahan terputus. Foto dan isian masih ada di halaman ini."));
    x.onloadend = () => (bar.hidden = true);
    x.send(data);
  });
}
document.addEventListener("submit", (e) => {
  const f = e.target;
  if (f.getAttribute("method") !== "post") return;
  e.preventDefault();
  if (f.dataset.confirm) {
    pending = f;
    $("#confirm p").textContent = f.dataset.confirm;
    openDialog(confirmBox);
  } else submit(f);
});
async function submit(f) {
  if (f.dataset.busy) return;
  $(".error", f)?.remove();
  const data = new FormData(f);
  data.set("csrf", csrf);
  if (data.has("repeat") && data.get("repeat") !== data.get("password"))
    return fail(f, "Konfirmasi sandi belum cocok.");
  if (data.get("reason") === "other" && !String(data.get("details") || "").trim())
    return fail(f, "Tambahkan keterangan laporan.");
  if (f === editor) {
    if (!data.has("methods[]")) return fail(f, "Pilih minimal satu cara penyerahan.");
    if (!pictures.length) return fail(f, "Tambahkan minimal satu foto.");
    for (const p of pictures) {
      data.append("photos[]", p.id);
      if (p.file) data.set(p.id, p.file);
    }
  }
  const b = $("button:not([type=button])", f);
  if (!b) return;
  const html = b.innerHTML;
  f.dataset.busy = "1";
  b.disabled = true;
  b.textContent = "…";
  f.setAttribute("aria-busy", "true");
  try {
    const d = await (f === editor
      ? upload(data)
      : fetch(location.href, { method: "POST", body: data }).then(parse));
    if (data.get("op") === "send") {
      f.elements.body.value = "";
      f.elements.key.value = key();
      f.elements.body.focus();
      await poll(true);
      return;
    }
    dirty = false;
    try { sessionStorage.setItem("sl-flash", d.msg || ""); } catch (_) { /* Storage may be disabled. Do not interrupt successful navigation. */ }
    if (d.go) location.assign(d.go);
    else location.reload();
  } catch (e) {
    fail(
      f,
      (e.message === "Failed to fetch" ? "Koneksi terputus. Coba lagi." : e.message) +
        (data.get("op") === "send" ? " Pesan belum dikonfirmasi. Tekan kirim lagi." : ""),
    );
  } finally {
    delete f.dataset.busy;
    b.disabled = false;
    b.innerHTML = html;
    f.removeAttribute("aria-busy");
  }
}
function dates() {
  let prev = "";
  for (const day of $$(".day")) day.remove();
  for (const m of $$("[data-mid]"))
    if (prev !== m.dataset.day) {
      prev = m.dataset.day;
      const d = document.createElement("div");
      d.className = "day";
      d.textContent = prev;
      m.before(d);
    }
}
const scroll = $(".scrollchat");
let seen = 0,
  lastThreads = 0;
async function markSeen(last) {
  if (!last || last <= seen || document.hidden) return;
  const data = new URLSearchParams({ op: "seen", id: room, last, key: key(), csrf });
  await fetch(location.href, { method: "POST", body: data }).then(parse);
  seen = last;
}
async function poll(force = false, older = false) {
  if (document.hidden || busy) return;
  busy = true;
  try {
    const u = new URL(location.href);
    u.searchParams.set("poll", "1");
    u.searchParams.set("version", version);
    if (room && Date.now() - lastThreads > 30000) {
      u.searchParams.set("threads", "1");
      lastThreads = Date.now();
    }
    const list = $$("[data-mid]"),
      last = list.at(-1)?.dataset.mid || 0;
    if (room) u.searchParams.set(older ? "before" : "last", older ? list[0]?.dataset.mid || 0 : last);
    const d = await fetch(u).then(parse),
      counter = $("#unread");
    if (counter) {
      counter.hidden = !d.count;
      counter.textContent = d.count;
    }
    if (d.threads !== undefined) $("#threads").innerHTML = d.threads;
    if (room) {
      const near = scroll.scrollHeight - scroll.scrollTop - scroll.clientHeight < 100,
        oldHeight = scroll.scrollHeight;
      if (d.messages && !older && Number(last) === 0 && d.messages.split("data-mid").length > 50)
        $("#older").hidden = false;
      if (d.messages) {
        $("#messages").insertAdjacentHTML(older ? "afterbegin" : "beforeend", d.messages);
        dates();
      }
      if (older) $("#older").hidden = !d.messages || !d.messages.includes("data-mid");
      if (d.head !== undefined && !$("dialog[open]")) {
        version = d.version;
        $("#roomhead").innerHTML = d.head;
        $("#deals").innerHTML = d.deals;
        $("#locked").hidden = d.write;
        icons();
      }
      for (const m of $$(".bubble.own"))
        if (Number(m.dataset.mid) <= d.read) $("small span", m).textContent = "Dibaca";
      if (older) scroll.scrollTop += scroll.scrollHeight - oldHeight;
      else if (force || near) scroll.scrollTop = scroll.scrollHeight;
      await markSeen(Number($$("[data-mid]").at(-1)?.dataset.mid || 0));
    }
  } catch (e) {
    toast("Pembaruan tertunda. Periksa koneksi atau muat ulang halaman.");
  } finally {
    busy = false;
  }
}
if (room) {
  dates();
  $("#older").hidden = $$("[data-mid]").length < 50;
  $("#older").onclick = () => poll(false, true);
  scroll.scrollTop = scroll.scrollHeight;
  const input = $(".send input[name=body]");
  input.oninput = () => {
    input.form.elements.key.value = key();
  };
  if (window.visualViewport) {
    const resize = () => {
      if (innerWidth < 800) $(".room").style.height = visualViewport.height + "px";
      else $(".room").style.removeProperty("height");
    };
    visualViewport.addEventListener("resize", resize);
    resize();
  }
}
if (Number(document.body.dataset.user)) {
  const active = document.body.dataset.page === "chat";
  let interval;
  function sync() {
    clearInterval(interval);
    if (!document.hidden) {
      poll();
      interval = setInterval(() => poll(), active ? 5000 : 30000);
    }
  }
  document.addEventListener("visibilitychange", sync);
  sync();
}
window.addEventListener("pageshow", (e) => {
  if (e.persisted && !dirty) location.reload();
});
icons();
try {
  toast(sessionStorage.getItem("sl-flash"));
  sessionStorage.removeItem("sl-flash");
} catch (_) { /* The application works without client-side flash storage. */ }
for (const img of $$(".photo")) {
  if (img.complete) img.classList.add("loaded");
  else img.addEventListener("load", () => img.classList.add("loaded"), { once: true });
}
