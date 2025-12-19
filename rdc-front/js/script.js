function openModal(modal) {
  modal.style.display = "flex";
  items.innerHTML = "<h4>Itens</h4>";
}

function closeModal(modal) {
  modal.style.display = "none";
}

let count = 1;
function addItem() {
  items.innerHTML +=
    `
        <div class="item-row" id="item-row-` +
    count +
    `">
            <input type="text" id="prod-` +
    count +
    `" placeholder="Produto">
            <input type="text" id="prec-` +
    count +
    `" placeholder="Preço">
            <input type="text" id="qtd-` +
    count +
    `" placeholder="Qtd">
    <button class="btn-red" onclick="removeItem(` +
    count +
    `)">Remover</button>
        </div>
    `;

  document.getElementById("prec-" + count).addEventListener("input", soNumero);
  document.getElementById("qtd-" + count).addEventListener("input", soNumero);

  count++;
}

function removeItem(count) {
  document.getElementById("item-row-" + count).remove();
}

function soNumero(event) {
  event.target.value = event.target.value
    .replace(/[^0-9.]/g, "") // permite apenas números e ponto
    .replace(/(\..*)\./g, "$1"); // impede mais de um ponto
}

document.getElementById("discount").addEventListener("input", soNumero);
document.getElementById("taxes").addEventListener("input", soNumero);
