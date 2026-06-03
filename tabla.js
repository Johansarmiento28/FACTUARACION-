// Ejemplo para productos en nueva factura
function agregarProducto() {
    let tabla = document.getElementById("tablaProductos");
    
    let fila = tabla.insertRow();
    fila.innerHTML = `
        <td><input type="text" class="form-control" name="producto_id[]"></td>
        <td><input type="number" class="form-control" name="cantidad[]" min="1" onchange="calcularTotal()"></td>
        <td><input type="number" step="0.01" class="form-control" name="precio[]" onchange="calcularTotal()"></td>
        <td class="subtotal">0.00</td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="eliminarFila(this)">×</button></td>
    `;
}

function calcularTotal() {
    let filas = document.querySelectorAll("#tablaProductos tr");
    let total = 0;
    
    filas.forEach(fila => {
        let cantidad = parseFloat(fila.cells[1].querySelector('input').value) || 0;
        let precio = parseFloat(fila.cells[2].querySelector('input').value) || 0;
        let subtotal = cantidad * precio;
        fila.cells[3].textContent = subtotal.toFixed(2);
        total += subtotal;
    });
    
    document.getElementById("totalFinal").textContent = total.toFixed(2);
}