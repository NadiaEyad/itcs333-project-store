document.addEventListener('DOMContentLoaded', function () {
  let table = document.querySelector('#orders-table');
  let ordersBody = document.querySelector('#orders-body');
  let emptyMsg = document.querySelector('#empty-msg');
  let detail = document.querySelector('#order-detail');
  let detailTitle = document.querySelector('#detail-title');
  let itemsBody = document.querySelector('#items-body');
  let detailTotal = document.querySelector('#detail-total');

  function addCell(row, text) {
    let cell = document.createElement('td');
    cell.textContent = text;
    row.appendChild(cell);
  }

  function money(value) {
    return '$' + Number(value).toFixed(2);
  }

  async function loadOrders() {
    let response = await apiFetch('../api/orders');
    if (!response) {
      return;
    }
    if (response.status === 401) {
      window.location.replace('../login.html');
      return;
    }
    if (!response.ok) {
      showBanner('Unable to load your orders (' + response.status + ').');
      return;
    }

    let body = await response.json();
    ordersBody.innerHTML = '';

    if (body.data.length === 0) {
      emptyMsg.hidden = false;
      table.hidden = true;
      return;
    }

    emptyMsg.hidden = true;
    table.hidden = false;

    for (let order of body.data) {
      let row = document.createElement('tr');
      addCell(row, '#' + order.id);
      addCell(row, order.created_at);
      addCell(row, money(order.total));

      let actionCell = document.createElement('td');
      let btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'details-btn';
      btn.value = order.id;
      btn.textContent = 'Details';
      actionCell.appendChild(btn);
      row.appendChild(actionCell);

      ordersBody.appendChild(row);
    }
  }

  async function showDetails(id) {
    let response = await apiFetch('../api/orders/' + id);
    if (!response) {
      return;
    }
    if (response.status === 401) {
      window.location.replace('../login.html');
      return;
    }
    if (!response.ok) {
      showBanner('Unable to load order #' + id + ' (' + response.status + ').');
      return;
    }

    let order = await response.json();
    detailTitle.textContent = 'Order #' + order.id;
    itemsBody.innerHTML = '';

    for (let item of order.items) {
      let row = document.createElement('tr');
      addCell(row, item.product_id);
      addCell(row, item.qty);
      addCell(row, money(item.unit_price));
      addCell(row, money(item.unit_price * item.qty));
      itemsBody.appendChild(row);
    }

    detailTotal.textContent = 'Total: ' + money(order.total);
    detail.hidden = false;
  }

  function handleTableClick(e) {
    if (e.target.classList.contains('details-btn')) {
      showDetails(e.target.value);
    }
  }

  ordersBody.addEventListener('click', handleTableClick);
  loadOrders();
});