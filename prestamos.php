<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'conexion.php';

// Handle loan request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_loan'])) {
    $selectedItems = $_POST['selected_items'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $errors = [];
    $success = false;
    $loanCode = null;
    $usuarioID = $_SESSION['user_id'];  // Obtener el ID del usuario logueado

    try {
        $bd->beginTransaction();

        // Generar código de 6 dígitos único (verifica en pendientes y activos para evitar duplicados)
        do {
            $loanCode = sprintf("%06d", rand(0, 999999));
            $sqlCheck = "SELECT COUNT(*) FROM prestamos_pendientes WHERE prestamoID = :loanCode 
                         UNION SELECT COUNT(*) FROM prestamos_activos WHERE prestamoID = :loanCode";
            $stmtCheck = $bd->prepare($sqlCheck);
            $stmtCheck->bindParam(':loanCode', $loanCode, PDO::PARAM_INT);
            $stmtCheck->execute();
            $exists = $stmtCheck->fetchColumn();
        } while ($exists > 0);

        // Insertar en prestamos_pendientes
        $sqlPrestamo = "INSERT INTO prestamos_pendientes (prestamoID, usuarioID) VALUES (:prestamoID, :usuarioID)";
        $stmtPrestamo = $bd->prepare($sqlPrestamo);
        $stmtPrestamo->bindParam(':prestamoID', $loanCode, PDO::PARAM_INT);
        $stmtPrestamo->bindParam(':usuarioID', $usuarioID, PDO::PARAM_INT);
        $stmtPrestamo->execute();

        // Validar e insertar detalles en prestamo_detalles como pendientes
        foreach ($selectedItems as $implementoID) {
            $quantity = isset($quantities[$implementoID]) ? (int)$quantities[$implementoID] : 0;

            if ($quantity <= 0) {
                $errors[] = "Cantidad inválida para el implemento ID $implementoID.";
                continue;
            }

            if ($quantity > 5) {
                $errors[] = "No se puede prestar más de 5 unidades por implemento.";
                continue;
            }

            // Check current quantity
            $sql = "SELECT Cantidad, implementoNombre FROM implementos WHERE implementoID = :implementoID";
            $stmt = $bd->prepare($sql);
            $stmt->bindParam(':implementoID', $implementoID, PDO::PARAM_INT);
            $stmt->execute();
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($current && $current['Cantidad'] >= $quantity) {
                // Update quantity
                $newQuantity = $current['Cantidad'] - $quantity;
                $sql = "UPDATE implementos SET Cantidad = :newQuantity WHERE implementoID = :implementoID";
                $stmt = $bd->prepare($sql);
                $stmt->bindParam(':newQuantity', $newQuantity, PDO::PARAM_INT);
                $stmt->bindParam(':implementoID', $implementoID, PDO::PARAM_INT);
                $stmt->execute();

                // Verificar que el prestamoID existe en prestamos_pendientes antes de insertar detalle
                $sqlCheckPendiente = "SELECT COUNT(*) FROM prestamos_pendientes WHERE prestamoID = :prestamoID";
                $stmtCheckPendiente = $bd->prepare($sqlCheckPendiente);
                $stmtCheckPendiente->bindParam(':prestamoID', $loanCode, PDO::PARAM_INT);
                $stmtCheckPendiente->execute();
                if ($stmtCheckPendiente->fetchColumn() > 0) {
                    $sqlDetalle = "INSERT INTO prestamo_detalles (prestamoID, implementoID, cantidad, tipoPrestamo, prestamoRefID) 
                                   VALUES (:prestamoID, :implementoID, :cantidad, 'pendiente', :prestamoID)";
                    $stmtDetalle = $bd->prepare($sqlDetalle);
                    $stmtDetalle->bindParam(':prestamoID', $loanCode, PDO::PARAM_INT);
                    $stmtDetalle->bindParam(':implementoID', $implementoID, PDO::PARAM_INT);
                    $stmtDetalle->bindParam(':cantidad', $quantity, PDO::PARAM_INT);
                    $stmtDetalle->execute();
                    $success = true;
                } else {
                    $errors[] = "Error: El préstamo ID $loanCode no existe en pendientes.";
                }
            } else {
                $errors[] = "No hay suficientes unidades disponibles de {$current['implementoNombre']}.";
            }
        }

        if ($success && empty($errors)) {
            $bd->commit();
            $message = "Préstamo registrado exitosamente. Cantidad actualizada.";
        } else {
            $bd->rollBack();
            $error = implode("<br>", $errors) ?: "No se seleccionaron implementos válidos.";
        }
    } catch (Exception $e) {
        $bd->rollBack();
        $error = "Error al procesar el préstamo: " . $e->getMessage();
    }
}

include 'template/header.php';
?>

<main>
    <section class="hero-section">
        <h2 style="text-align: center; margin-bottom: 20px;">Inventario de Implementos</h2>
        <?php
        if (isset($message)) {
            echo '<p style="text-align: center; color: #1a734d; font-weight: bold;">' . $message . '</p>';
        }
        if (isset($error)) {
            echo '<p style="text-align: center; color: #d12e2e; font-weight: bold;">' . $error . '</p>';
        }
        ?>
        <div class="card" style="margin: 20px;">
            <div class="card-content">
                <form method="POST" action="prestamos.php" id="loanForm">
                    <?php
                    try {
                        // Query to fetch implementos
                        $sql = "SELECT implementoID, implementoNombre, Cantidad FROM implementos";
                        $stmt = $bd->prepare($sql);
                        $stmt->execute();
                        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        if (count($result) > 0) {
                            echo '<table style="width: 100%; border-collapse: collapse; margin-top: 20px;">';
                            echo '<thead>';
                            echo '<tr style="background-color: #4CAF50; color: white;">';
                            echo '<th style="padding: 12px; border: 1px solid #ddd;">Seleccionar</th>';
                            echo '<th style="padding: 12px; border: 1px solid #ddd;">ID</th>';
                            echo '<th style="padding: 12px; border: 1px solid #ddd;">Nombre</th>';
                            echo '<th style="padding: 12px; border: 1px solid #ddd;">Cantidad Disponible</th>';
                            echo '<th style="padding: 12px; border: 1px solid #ddd;">Cantidad a Prestar (máx 5)</th>';
                            echo '</tr>';
                            echo '</thead>';
                            echo '<tbody>';
                            foreach ($result as $row) {
                                $maxLoan = min(5, $row["Cantidad"]);  // Máx 5 o lo disponible
                                echo '<tr>';
                                echo '<td style="padding: 12px; border: 1px solid #ddd; text-align: center;">';
                                echo '<input type="checkbox" name="selected_items[]" value="' . $row["implementoID"] . '" class="item-checkbox">';
                                echo '</td>';
                                echo '<td style="padding: 12px; border: 1px solid #ddd; text-align: center;">' . $row["implementoID"] . '</td>';
                                echo '<td style="padding: 12px; border: 1px solid #ddd;">' . $row["implementoNombre"] . '</td>';
                                echo '<td style="padding: 12px; border: 1px solid #ddd; text-align: center;">' . $row["Cantidad"] . '</td>';
                                echo '<td style="padding: 12px; border: 1px solid #ddd; text-align: center;">';
                                echo '<input type="number" name="quantity[' . $row["implementoID"] . ']" min="0" max="' . $maxLoan . '" value="0" class="quantity-input" disabled>';
                                echo '</td>';
                                echo '</tr>';
                            }
                            echo '</tbody>';
                            echo '</table>';
                            echo '<button type="submit" name="submit_loan" class="btn-ingresar" style="margin-top: 20px;">Confirmar Préstamo</button>';
                        } else {
                            echo '<p style="text-align: center; color: #666;">No hay implementos disponibles en el inventario.</p>';
                        }
                    } catch (Exception $e) {
                        echo '<p style="text-align: center; color: #d12e2e;">Error al consultar el inventario: ' . $e->getMessage() . '</p>';
                    }
                    ?>
                </form>
            </div>
        </div>
    </section>

    <!-- Loan Code Modal -->
    <?php if (isset($loanCode)): ?>
    <div id="loanCodeModal" style="display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="login-card" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <h2>Préstamo Confirmado</h2>
            <p>El código de tu préstamo es el siguiente:</p>
            <p style="font-size: 1.5em; font-weight: bold; color: #1a734d;"><?php echo $loanCode; ?></p>
            <button type="button" id="closeLoanCodeModal" class="btn-ingresar">Cerrar</button>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php include 'template/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.item-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const quantityInput = this.closest('tr').querySelector('.quantity-input');
            quantityInput.disabled = !this.checked;
            if (!this.checked) {
                quantityInput.value = 0;
            }
        });
    });

    document.getElementById('loanForm').addEventListener('submit', function(e) {
        const checked = document.querySelectorAll('.item-checkbox:checked');
        if (checked.length === 0) {
            e.preventDefault();
            alert('Por favor, selecciona al menos un implemento.');
        }
    });

    const closeModalButton = document.getElementById('closeLoanCodeModal');
    if (closeModalButton) {
        closeModalButton.addEventListener('click', function() {
            const modal = document.getElementById('loanCodeModal');
            modal.style.display = 'none';
        });

        // Close modal when clicking outside
        const modal = document.getElementById('loanCodeModal');
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }
});
</script>
</body>
</html>