const API_BASE = "http://localhost:80";

let nextCursor = null;
let previousCursor = null;

const perPage = 10;

let filters = {
  customer_name: "",
  status: "",
};

/* =========================
   LOADING GLOBAL
========================= */

function showLoading() {
  document.getElementById("global-loading")?.classList.remove("hidden");
}

function hideLoading() {
  document.getElementById("global-loading")?.classList.add("hidden");
}

/* =========================
   LISTAGEM + PAGINAÇÃO
========================= */

async function loadOrders(cursor = null) {
  showLoading();

  try {
    const params = new URLSearchParams({
      per_page: perPage,
      customer_name: filters.customer_name,
      status: filters.status,
    });

    if (cursor) {
      params.append("cursor", cursor);
    }

    const response = await fetch(`${API_BASE}/orders?${params}`);
    const data = await response.json();

    renderOrders(data.orders ?? []);

    nextCursor = data.next_cursor ?? null;
    previousCursor = data.previous_cursor ?? null;

    renderPagination();
  } finally {
    hideLoading();
  }
}

function renderOrders(orders) {
  const tbody = document.getElementById("ordersTable");
  tbody.innerHTML = "";

  orders.forEach((order) => {
    const canUpdateStatus = !["paid", "cancelled"].includes(order.status);

    tbody.innerHTML += `
      <tr>
        <td>${order.id}</td>
        <td>${order.customer_name}</td>
        <td>${order.status}</td>
        <td>R$ ${order.total ?? "0.00"}</td>
        <td>
          ${
            canUpdateStatus
              ? `<button class="btn-blue" onclick="updateOrderStatusModal('${order.id}')">
                    Atualizar Status
                 </button>`
              : ""
          }
        </td>
        <td>
          <button class="btn-red" onclick="deleteOrder('${order.id}')">
            Excluir Pedido
          </button>
        </td>
        <td>
          <button class="btn-green" onclick="visualizeOrder('${order.id}')">
            Visualizar Pedido
          </button>
        </td>
      </tr>
    `;
  });
}

function renderPagination() {
  const pagination = document.getElementById("pagination");
  pagination.innerHTML = "";

  const prevBtn = document.createElement("button");
  prevBtn.textContent = "Anterior";
  prevBtn.disabled = !previousCursor;
  prevBtn.onclick = () => loadOrders(previousCursor);

  const nextBtn = document.createElement("button");
  nextBtn.textContent = "Próximo";
  nextBtn.disabled = !nextCursor;
  nextBtn.onclick = () => loadOrders(nextCursor);

  pagination.appendChild(prevBtn);
  pagination.appendChild(nextBtn);
}

/* =========================
   FILTROS
========================= */

document.getElementById("filterName").addEventListener("input", (e) => {
  const value = e.target.value;

  if (value.length >= 4 || value.length === 0) {
    filters.customer_name = value;
    resetPagination();
    loadOrders();
  }
});

document.getElementById("filterStatus").addEventListener("change", (e) => {
  filters.status = e.target.value;
  resetPagination();
  loadOrders();
});

function resetPagination() {
  nextCursor = null;
  previousCursor = null;
}

/* =========================
   CREATE ORDER
========================= */

async function saveOrder() {
  showLoading();

  try {
    const customerName = document.getElementById("customerName").value;
    const notes = document.getElementById("notes")?.value;
    const discount = document.getElementById("discount")?.value;
    const taxes = document.getElementById("taxes")?.value;

    const items = Array.from(document.querySelectorAll(".item-row")).map(
      (row) => ({
        product_name: row.children[0].value,
        price: Number(row.children[1].value),
        quantity: Number(row.children[2].value),
      })
    );

    const response = await fetch(`${API_BASE}/orders`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        customer_name: customerName,
        status: "draft",
        notes: notes ? { note: notes } : null,
        discount: discount ? Number(discount) : null,
        tax: taxes ? Number(taxes) : null,
        items,
      }),
    });

    if (!response.ok) {
      alert("Erro ao criar pedido");
      return;
    }

    closeModal(orderModal);
    resetPagination();
    loadOrders();
  } finally {
    hideLoading();
  }
}

/* =========================
   UPDATE STATUS
========================= */

async function updateOrderStatus(id, status = "pending") {
  showLoading();

  try {
    await fetch(`${API_BASE}/order/${id}/status`, {
      method: "PUT",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status }),
    });

    closeModal(orderStatusUpdateModal);
    resetPagination();
    loadOrders();
  } finally {
    hideLoading();
  }
}

async function updateOrderStatusModal(id) {
  showLoading();

  try {
    const response = await fetch(`${API_BASE}/order/${id}`);
    const data = await response.json();

    let newStatusOptions = "";

    if (data.status === "draft") {
      newStatusOptions += `<option value="pending">Pending</option>`;
    }

    if (data.status === "pending") {
      newStatusOptions += `<option value="paid">Paid</option>`;
      newStatusOptions += `<option value="cancelled">Cancelled</option>`;
    }

    const statusSelect = document.getElementById("status-select");
    statusSelect.innerHTML = newStatusOptions;

    const btnUpdate = document.getElementById("btnUpdateOrderStatus");
    btnUpdate.onclick = () => {
      updateOrderStatus(id, statusSelect.value);
    };

    openModal(orderStatusUpdateModal);
  } finally {
    hideLoading();
  }
}

/* =========================
   DELETE
========================= */

async function deleteOrder(id) {
  if (!confirm("Deseja remover o pedido?")) return;

  showLoading();

  try {
    await fetch(`${API_BASE}/order/${id}`, {
      method: "DELETE",
    });

    resetPagination();
    loadOrders();
  } finally {
    hideLoading();
  }
}

/* =========================
   VISUALIZE ORDER
========================= */

async function visualizeOrder(id) {
  showLoading();

  try {
    const response = await fetch(`${API_BASE}/order/${id}`);
    const data = await response.json();

    const modal = document.getElementById("orderVisualizeModal");

    modal.querySelector("#customerName").value = data.customer_name;
    modal.querySelector("#discount").value = data.discount;
    modal.querySelector("#taxes").value = data.tax;
    modal.querySelector("#notes").value = data.notes;

    const itemsContainer = modal.querySelector("#visualize-items");
    itemsContainer.innerHTML = "";

    data.items.forEach((item) => {
      itemsContainer.innerHTML += `
        <div class="item-row">
          <input type="text" value="${item.product_name}" disabled>
          <input type="text" value="${item.unit_price}" disabled>
          <input type="text" value="${item.quantity}" disabled>
        </div>
      `;
    });

    openModal(orderVisualizeModal);
  } finally {
    hideLoading();
  }
}

/* =========================
   INIT
========================= */

document.addEventListener("DOMContentLoaded", () => {
  loadOrders();
});
