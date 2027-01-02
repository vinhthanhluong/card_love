/* Cột thư mục trong Media Library và khung chọn ảnh. Dữ liệu + AJAX: includes/media_folders.php */
(function ($) {
  const config = window.cardMediaFolders;
  if (!config) return;
  const hasModal = !!(window.wp && wp.media && wp.media.view && wp.media.view.AttachmentsBrowser);
  const ALL = 0;
  const NONE = -1;
  const panels = new Set();
  let folders = config.folders;
  let current = config.current || ALL; // dùng chung cho các khung trên trang: mở field khác vẫn ở thư mục vừa chọn

  const find = (id) => folders.find((f) => f.id === id);
  const childrenOf = (id) => folders.filter((f) => f.parent === id);
  const total = (f) => childrenOf(f.id).reduce((sum, child) => sum + total(child), f.count);

  function request(op, data) {
    return $.post(window.ajaxurl, { action: "card_media_folder", nonce: config.nonce, op, ...data }).then(
      (res) => {
        if (!res.success) {
          window.alert(res.data || "Không lưu được, hãy thử lại.");
          return $.Deferred().reject();
        }
        folders = res.data.folders;
        if (current > 0 && !find(current)) current = ALL;
        return res.data;
      },
      () => window.alert("Không kết nối được, hãy tải lại trang rồi thử lại."),
    );
  }

  function button(className, text, onClick, title) {
    const el = document.createElement("button");
    el.type = "button";
    el.className = className;
    el.textContent = text;
    if (title) el.title = title;
    el.addEventListener("click", onClick);
    return el;
  }

  class Panel {
    constructor(browser) {
      this.el = document.createElement("div");
      this.el.className = "card-folders";
      this.el.setAttribute("role", "group");
      this.el.setAttribute("aria-label", "Thư mục ảnh");
      this.mount(browser);
      this.applyFilter();
      this.render();
      this.el.addEventListener("pointerdown", (e) => {
        e.stopPropagation();
        this.startFolderDrag(e);
      });
    }

    /** Gắn cột vào khung ảnh (dạng lưới, khung chọn ảnh) */
    mount(browser) {
      this.browser = browser;
      browser.$el.addClass("has-card-folders");
      // phải là view con: WP vẽ lại khung sẽ bỏ các phần tử chèn tay
      browser.views.add(new wp.media.View({ el: this.el, controller: browser.controller }), { at: 0 });
      browser.el.addEventListener("pointerdown", (e) => this.startDrag(e));
    }

    /** Lọc danh sách ảnh theo thư mục đang chọn */
    applyFilter() {
      const props = this.browser.collection.props;
      if ((props.get("card_folder") || ALL) === current) return;
      if (current === ALL) props.unset("card_folder");
      else props.set("card_folder", current);
    }

    /** Tải lại ảnh từ server (sau khi upload / chuyển ảnh) */
    reload() {
      this.browser.collection._requery(true);
    }

    render() {
      const list = document.createElement("div");
      list.className = "card-folders__list";
      list.append(this.item(ALL, "Tất cả ảnh"), this.item(NONE, "Chưa phân loại"));
      const addLevel = (parent, depth) =>
        childrenOf(parent).forEach((f) => {
          list.append(this.item(f.id, f.name, depth, total(f)));
          addLevel(f.id, depth + 1);
        });
      addLevel(0, 0);

      const tools = document.createElement("div");
      tools.className = "card-folders__tools";
      if (config.canManage) {
        tools.append(button("button button-small", "+ Thư mục mới", () => this.create(null)));
        if (config.filebird) tools.append(button("button button-small", "Nhập từ FileBird", () => this.importFileBird()));
      }
      this.el.replaceChildren(tools, list);
    }

    item(id, name, depth = 0, count) {
      const row = document.createElement("div");
      row.className = "card-folders__row";
      row.dataset.folder = id;

      const el = button("card-folders__item", "", () => select(id));
      el.style.paddingLeft = 10 + depth * 16 + "px";
      el.setAttribute("aria-pressed", String(id === current));
      const label = document.createElement("span");
      label.className = "card-folders__name";
      label.textContent = name;
      el.append(label);
      if (count !== undefined) {
        const badge = document.createElement("span");
        badge.className = "card-folders__count";
        badge.textContent = count;
        el.append(badge);
      }
      row.append(el);

      if (id > 0 && config.canManage) {
        const folder = find(id);
        const actions = document.createElement("div");
        actions.className = "card-folders__actions";
        const add = (icon, title, onClick) => {
          const action = button(`card-folders__action dashicons dashicons-${icon}`, "", onClick, title);
          action.setAttribute("aria-label", `${title}: ${name}`);
          actions.append(action);
        };
        add("plus-alt2", "Thêm thư mục con", () => this.create(folder));
        add("edit", "Đổi tên", () => this.rename(folder));
        add("trash", "Xoá thư mục", () => this.remove(folder));
        row.append(actions);
      }
      return row;
    }

    create(parent) {
      const name = window.prompt(parent ? `Tên thư mục mới trong "${parent.name}":` : "Tên thư mục mới:");
      if (name && name.trim()) request("create", { name, id: parent ? parent.id : 0 }).then(refresh);
    }

    rename(folder) {
      const name = window.prompt("Tên mới:", folder.name);
      if (name && name.trim()) request("rename", { name, id: folder.id }).then(refresh);
    }

    remove(folder) {
      let text = `Xoá thư mục "${folder.name}"?\nẢnh bên trong không bị xoá, chỉ chuyển về "Chưa phân loại".`;
      if (childrenOf(folder.id).length) text += "\nThư mục con được giữ lại và chuyển lên 1 cấp.";
      if (window.confirm(text)) request("delete", { id: folder.id }).then(() => refresh(true));
    }

    importFileBird() {
      request("import", {}).then(() => {
        config.filebird = false;
        refresh();
        window.alert("Đã nhập xong. Bây giờ bạn có thể tắt plugin FileBird.");
      });
    }

    /** Kéo ảnh vào thư mục (đang chọn nhiều ảnh thì chuyển cả nhóm) */
    startDrag(event) {
      const tile = event.target.closest(".attachment[data-id]");
      if (!tile) return;
      const id = Number(tile.dataset.id);
      const state = this.browser.controller.state();
      const selection = state && state.get("selection");
      const ids = selection && selection.get(id) ? selection.pluck("id") : [id];
      this.drag(event, `${ids.length} ảnh`, (folder) => folder !== ALL, (folder) =>
        request("move", { id: folder, attachments: ids }).then(() => refresh(true)),
      );
    }

    /** Kéo thư mục vào thư mục khác; thả vào "Tất cả ảnh" để đưa ra ngoài cùng */
    startFolderDrag(event) {
      const item = event.target.closest(".card-folders__item");
      const id = item ? Number(item.parentElement.dataset.folder) : 0;
      if (id <= 0 || !config.canManage) return;
      const inside = (folder) => folder > 0 && (folder === id || inside(find(folder).parent));
      const allowed = (folder) => folder !== NONE && folder !== find(id).parent && !inside(folder);
      this.drag(event, find(id).name, allowed, (folder) =>
        request("reparent", { id, parent: folder }).then(() => refresh(true)),
      );
    }

    /** Kéo thả chung: allowed(id) = được thả vào thư mục này không, drop(id) = khi thả */
    drag(event, text, allowed, drop) {
      if (event.button !== 0 || event.pointerType === "touch") return;
      let ghost = null;
      let target = null;

      const move = (e) => {
        if (!ghost) {
          if (Math.hypot(e.clientX - event.clientX, e.clientY - event.clientY) < 8) return;
          ghost = document.createElement("div");
          ghost.className = "card-folders-ghost";
          ghost.textContent = text;
          document.body.append(ghost);
          document.body.classList.add("card-folders-dragging");
          window.getSelection().removeAllRanges();
        }
        ghost.style.transform = `translate(${e.clientX + 12}px, ${e.clientY + 12}px)`;
        const under = document.elementFromPoint(e.clientX, e.clientY);
        const row = under && under.closest(".card-folders__row");
        const next = row && allowed(Number(row.dataset.folder)) ? row : null;
        if (next === target) return;
        if (target) target.classList.remove("is-target");
        if (next) next.classList.add("is-target");
        target = next;
      };
      const stop = (e) => {
        document.removeEventListener("pointermove", move);
        document.removeEventListener("pointerup", stop);
        document.removeEventListener("pointercancel", stop);
        if (!ghost) return;
        ghost.remove();
        document.body.classList.remove("card-folders-dragging");
        if (target) target.classList.remove("is-target");
        // thả chuột xong trình duyệt có thể bắn thêm click → không để nó chọn ảnh / mở thư mục
        const block = (c) => {
          c.preventDefault();
          c.stopPropagation();
        };
        document.addEventListener("click", block, { capture: true, once: true });
        setTimeout(() => document.removeEventListener("click", block, { capture: true }), 0);
        if (target && e.type === "pointerup") drop(Number(target.dataset.folder));
      };
      document.addEventListener("pointermove", move);
      document.addEventListener("pointerup", stop);
      document.addEventListener("pointercancel", stop);
    }
  }

  /**
   * Cột thư mục ở trang Media dạng danh sách.
   * Ảnh do server in ra nên chọn thư mục / chuyển ảnh = mở lại trang với ?card_folder=<id>.
   */
  class ListPanel extends Panel {
    mount(form) {
      const layout = document.createElement("div");
      layout.className = "card-folders-layout";
      form.before(layout);
      layout.append(this.el, form);

      // giữ thư mục khi bấm Filter / tìm kiếm
      this.input = document.createElement("input");
      this.input.type = "hidden";
      this.input.name = "card_folder";
      form.append(this.input);

      const rows = form.querySelector("#the-list");
      if (!rows) return;
      rows.addEventListener("pointerdown", (e) => this.startDrag(e));
      // link và ảnh có kiểu kéo riêng của trình duyệt, tắt để kéo được cả dòng
      rows.addEventListener("dragstart", (e) => e.preventDefault());
    }

    applyFilter() {
      this.input.value = current;
      this.input.disabled = current === ALL;
    }

    reload() {
      openInList(current, true);
    }

    startDrag(event) {
      const row = event.target.closest("tr[id^='post-']");
      if (!row || event.target.closest("input, button, select, textarea, label")) return;
      const checked = [...row.parentElement.querySelectorAll("input[name='media[]']:checked")].map((box) => Number(box.value));
      const id = Number(row.id.replace("post-", ""));
      const ids = checked.includes(id) ? checked : [id];
      this.drag(event, `${ids.length} ảnh`, (folder) => folder !== ALL, (folder) =>
        request("move", { id: folder, attachments: ids }).then(() => refresh(true)),
      );
    }
  }

  function openInList(id, keepPage) {
    const url = new URL(window.location.href);
    if (id === ALL) url.searchParams.delete("card_folder");
    else url.searchParams.set("card_folder", id);
    if (!keepPage) url.searchParams.delete("paged");
    window.location.assign(url);
  }

  function refresh(reload) {
    panels.forEach((panel) => {
      if (!panel.el.isConnected) return;
      panel.applyFilter();
      panel.render();
      if (reload === true) panel.reload();
    });
  }

  function select(id) {
    if (config.listMode) {
      openInList(id);
      return;
    }
    current = id;
    refresh();
  }

  if (config.listMode) {
    $(() => {
      const form = document.getElementById("posts-filter");
      if (form) panels.add(new ListPanel(form));
    });
    return;
  }
  if (!hasModal) return;

  const Browser = wp.media.view.AttachmentsBrowser;
  wp.media.view.AttachmentsBrowser = Browser.extend({
    initialize() {
      Browser.prototype.initialize.apply(this, arguments);
      // màn sắp xếp gallery không lấy ảnh từ server nên không cần thư mục
      if (!this.collection.props.get("query")) return;
      const panel = new Panel(this);
      this.cardFolders = panel;
      panels.add(panel);
      // khung được mở lại: đồng bộ với thư mục đang chọn
      // (không dùng listenTo: ACF huỷ khung khi đóng, Backbone sẽ dọn listener 2 lần và báo lỗi)
      this.controller.on("open", () => {
        if (!panels.has(panel)) return;
        panel.applyFilter();
        panel.render();
      });
    },
    remove() {
      panels.delete(this.cardFolders);
      return Browser.prototype.remove.apply(this, arguments);
    },
  });

  // Upload vào thư mục đang chọn
  if (wp.Uploader) {
    const init = wp.Uploader.prototype.init;
    wp.Uploader.prototype.init = function () {
      init.apply(this, arguments);
      this.uploader.bind("BeforeUpload", (up) => {
        up.settings.multipart_params.card_folder = current > 0 ? current : 0;
      });
      this.uploader.bind("UploadComplete", () => {
        if (current === ALL) return;
        // đọc lại danh sách để có số ảnh mới
        request("move", { id: current, attachments: [] }).then(() => refresh(true));
      });
    };
  }
})(jQuery);
