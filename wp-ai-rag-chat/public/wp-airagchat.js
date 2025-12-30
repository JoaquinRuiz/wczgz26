(function () {
  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/\"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function appendMessage(container, role, text) {
    var item = document.createElement("div");
    item.className = "wp-airagchat__msg wp-airagchat__msg--" + role;
    item.innerHTML = "<div class=\"wp-airagchat__bubble\">" + escapeHtml(text) + "</div>";
    container.appendChild(item);
    container.scrollTop = container.scrollHeight;
  }

  function initChat(root) {
    var form = root.querySelector(".wp-airagchat__form");
    var input = root.querySelector(".wp-airagchat__input");
    var messages = root.querySelector(".wp-airagchat__messages");

    if (!form || !input || !messages) return;

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var q = (input.value || "").trim();
      if (!q) return;

      appendMessage(messages, "user", q);
      input.value = "";

      fetch(WPAIRAGCHAT.endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-WP-Nonce": WPAIRAGCHAT.nonce,
        },
        body: JSON.stringify({ question: q }),
      })
        .then(function (r) {
          return r.json().then(function (data) {
            return { ok: r.ok, status: r.status, data: data };
          });
        })
        .then(function (res) {
          if (!res.ok) {
            var msg = (res.data && (res.data.message || res.data.code)) || "Error";
            appendMessage(messages, "assistant", msg);
            return;
          }
          appendMessage(messages, "assistant", res.data.answer || "(sin respuesta)");
        })
        .catch(function () {
          appendMessage(messages, "assistant", "Error de red.");
        });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    var roots = document.querySelectorAll(".wp-airagchat[data-wp-airagchat='1']");
    for (var i = 0; i < roots.length; i++) {
      initChat(roots[i]);
    }
  });
})();
