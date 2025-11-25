
document.getElementById("searchInput").addEventListener("keyup", function() {
  let filter = this.value.toLowerCase();
  let rows = document.querySelectorAll("#requestTable tbody tr");
  rows.forEach(row => {
    let text = row.innerText.toLowerCase();
    row.style.display = text.includes(filter) ? "" : "none";
  });
});


document.getElementById("statusFilter").addEventListener("change", function() {
  let status = this.value;
  let rows = document.querySelectorAll("#requestTable tbody tr");
  rows.forEach(row => {
    if (status === "all" || row.dataset.status === status) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
});


function exportCSV() {
  let rows = document.querySelectorAll("table tr");
  let csv = [];
  rows.forEach(row => {
    let cols = row.querySelectorAll("td, th");
    let rowData = [];
    cols.forEach(col => rowData.push(col.innerText));
    csv.push(rowData.join(","));
  });

  let csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
  let link = document.createElement("a");
  link.setAttribute("href", csvContent);
  link.setAttribute("download", "requests.csv");
  document.body.appendChild(link);
  link.click();
}
