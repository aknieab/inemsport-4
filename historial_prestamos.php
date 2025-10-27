<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Incluir la conexión a la base de datos
include 'conexion.php';

// Manejar acciones de aprobación/rechazo/devolución
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['accept_loan'])) {
        $prestamoID = (int)($_POST['prestamoID'] ?? 0);
        try {
            $bd->beginTransaction();

            // Verificar que el préstamo existe en pendientes
            $sqlCheck = "SELECT usuarioID FROM prestamos_pendientes WHERE prestamoID = :prestamoID";
            $stmtCheck = $bd->prepare($sqlCheck);
            $stmtCheck->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
            $stmtCheck->execute();
            $loan = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($loan) {
                // Mover a activos
                $sqlMove = "INSERT INTO prestamos_activos (prestamoID, usuarioID) VALUES (:prestamoID, :usuarioID)";
                $stmtMove = $bd->prepare($sqlMove);
                $stmtMove->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtMove->bindParam(':usuarioID', $loan['usuarioID'], PDO::PARAM_INT);
                $stmtMove->execute();

                // Verificar que el prestamoID ahora existe en activos antes de actualizar detalles
                $sqlCheckActivo = "SELECT COUNT(*) FROM prestamos_activos WHERE prestamoID = :prestamoID";
                $stmtCheckActivo = $bd->prepare($sqlCheckActivo);
                $stmtCheckActivo->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtCheckActivo->execute();
                if ($stmtCheckActivo->fetchColumn() > 0) {
                    $sqlUpdateDetails = "UPDATE prestamo_detalles SET tipoPrestamo = 'activo', prestamoRefID = :prestamoID 
                                        WHERE tipoPrestamo = 'pendiente' AND prestamoRefID = :prestamoID";
                    $stmtUpdateDetails = $bd->prepare($sqlUpdateDetails);
                    $stmtUpdateDetails->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                    $stmtUpdateDetails->execute();
                } else {
                    throw new Exception("Error: El préstamo ID $prestamoID no se movió a activos correctamente.");
                }

                // Eliminar de pendientes
                $sqlDelete = "DELETE FROM prestamos_pendientes WHERE prestamoID = :prestamoID";
                $stmtDelete = $bd->prepare($sqlDelete);
                $stmtDelete->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDelete->execute();

                $bd->commit();
                $message = "Préstamo con código " . sprintf("%06d", $prestamoID) . " aceptado exitosamente.";
            } else {
                $bd->rollBack();
                $error = "No se encontró el préstamo pendiente o no tienes permiso.";
            }
        } catch (Exception $e) {
            $bd->rollBack();
            $error = "Error al aceptar el préstamo: " . $e->getMessage();
        }
    } elseif (isset($_POST['reject_loan'])) {
        $prestamoID = (int)($_POST['prestamoID'] ?? 0);
        try {
            $bd->beginTransaction();

            // Verificar que el préstamo existe en pendientes
            $sqlCheck = "SELECT usuarioID FROM prestamos_pendientes WHERE prestamoID = :prestamoID";
            $stmtCheck = $bd->prepare($sqlCheck);
            $stmtCheck->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
            $stmtCheck->execute();
            if ($stmtCheck->fetchColumn()) {
                // Obtener detalles para devolver implementos
                $sqlDetails = "SELECT implementoID, cantidad FROM prestamo_detalles WHERE tipoPrestamo = 'pendiente' AND prestamoRefID = :prestamoID";
                $stmtDetails = $bd->prepare($sqlDetails);
                $stmtDetails->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDetails->execute();
                $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

                // Devolver cantidades a implementos
                foreach ($details as $detail) {
                    $sqlUpdate = "UPDATE implementos SET Cantidad = Cantidad + :cantidad WHERE implementoID = :implementoID";
                    $stmtUpdate = $bd->prepare($sqlUpdate);
                    $stmtUpdate->bindParam(':cantidad', $detail['cantidad'], PDO::PARAM_INT);
                    $stmtUpdate->bindParam(':implementoID', $detail['implementoID'], PDO::PARAM_INT);
                    $stmtUpdate->execute();
                }

                // Eliminar detalles y préstamo pendiente
                $sqlDeleteDetails = "DELETE FROM prestamo_detalles WHERE tipoPrestamo = 'pendiente' AND prestamoRefID = :prestamoID";
                $stmtDeleteDetails = $bd->prepare($sqlDeleteDetails);
                $stmtDeleteDetails->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDeleteDetails->execute();

                $sqlDeleteLoan = "DELETE FROM prestamos_pendientes WHERE prestamoID = :prestamoID";
                $stmtDeleteLoan = $bd->prepare($sqlDeleteLoan);
                $stmtDeleteLoan->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDeleteLoan->execute();

                $bd->commit();
                $message = "Préstamo con código " . sprintf("%06d", $prestamoID) . " rechazado y implementos devueltos.";
            } else {
                $bd->rollBack();
                $error = "No se encontró el préstamo pendiente.";
            }
        } catch (Exception $e) {
            $bd->rollBack();
            $error = "Error al rechazar el préstamo: " . $e->getMessage();
        }
    } elseif (isset($_POST['return_loan'])) {
        $prestamoID = (int)($_POST['prestamoID'] ?? 0);
        try {
            $bd->beginTransaction();

            // Verificar que el préstamo existe en activos
            $sqlCheck = "SELECT usuarioID FROM prestamos_activos WHERE prestamoID = :prestamoID";
            $stmtCheck = $bd->prepare($sqlCheck);
            $stmtCheck->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
            $stmtCheck->execute();
            $loan = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($loan && $loan['usuarioID'] == $_SESSION['user_id']) {
                // Obtener detalles para devolver implementos
                $sqlDetails = "SELECT implementoID, cantidad FROM prestamo_detalles WHERE tipoPrestamo = 'activo' AND prestamoRefID = :prestamoID";
                $stmtDetails = $bd->prepare($sqlDetails);
                $stmtDetails->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDetails->execute();
                $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

                // Devolver cantidades a implementos
                foreach ($details as $detail) {
                    $sqlUpdate = "UPDATE implementos SET Cantidad = Cantidad + :cantidad WHERE implementoID = :implementoID";
                    $stmtUpdate = $bd->prepare($sqlUpdate);
                    $stmtUpdate->bindParam(':cantidad', $detail['cantidad'], PDO::PARAM_INT);
                    $stmtUpdate->bindParam(':implementoID', $detail['implementoID'], PDO::PARAM_INT);
                    $stmtUpdate->execute();
                }

                // Eliminar detalles y préstamo activo
                $sqlDeleteDetails = "DELETE FROM prestamo_detalles WHERE tipoPrestamo = 'activo' AND prestamoRefID = :prestamoID";
                $stmtDeleteDetails = $bd->prepare($sqlDeleteDetails);
                $stmtDeleteDetails->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDeleteDetails->execute();

                $sqlDeleteLoan = "DELETE FROM prestamos_activos WHERE prestamoID = :prestamoID";
                $stmtDeleteLoan = $bd->prepare($sqlDeleteLoan);
                $stmtDeleteLoan->bindParam(':prestamoID', $prestamoID, PDO::PARAM_INT);
                $stmtDeleteLoan->execute();

                $bd->commit();
                $message = "Préstamo con código " . sprintf("%06d", $prestamoID) . " devuelto exitosamente.";
            } else {
                $bd->rollBack();
                $error = "este préstamo no existe.";
            }
        } catch (Exception $e) {
            $bd->rollBack();
            $error = "Error al procesar la devolución: " . $e->getMessage();
        }
    }
}

// Consultas para obtener los datos
$sqlPendientes = "SELECT pp.prestamoID, u.ID as usuarioCodigo, u.NOMBRE as usuarioNombre, i.implementoNombre, pd.cantidad, pp.fechaSolicitud
                  FROM prestamos_pendientes pp
                  JOIN usuarios u ON pp.usuarioID = u.ID
                  JOIN prestamo_detalles pd ON pd.prestamoRefID = pp.prestamoID AND pd.tipoPrestamo = 'pendiente'
                  JOIN implementos i ON pd.implementoID = i.implementoID
                  ORDER BY pp.fechaSolicitud DESC";

$sqlActivos = "SELECT pa.prestamoID, u.ID as usuarioCodigo, u.NOMBRE as usuarioNombre, i.implementoNombre, pd.cantidad, pa.fechaAprobacion
               FROM prestamos_activos pa
               JOIN usuarios u ON pa.usuarioID = u.ID
               JOIN prestamo_detalles pd ON pd.prestamoRefID = pa.prestamoID AND pd.tipoPrestamo = 'activo'
               JOIN implementos i ON pd.implementoID = i.implementoID
               ORDER BY pa.fechaAprobacion DESC";

$stmtPendientes = $bd->prepare($sqlPendientes);
$stmtPendientes->execute();
$resultsPendientes = $stmtPendientes->fetchAll(PDO::FETCH_ASSOC);

$stmtActivos = $bd->prepare($sqlActivos);
$stmtActivos->execute();
$resultsActivos = $stmtActivos->fetchAll(PDO::FETCH_ASSOC);

// Agrupar resultados
$pendientes = [];
foreach ($resultsPendientes as $row) {
    $id = $row['prestamoID'];
    if (!isset($pendientes[$id])) {
        $pendientes[$id] = [
            'id_crudo' => $id,
            'codigo' => sprintf("%06d", $id),
            'usuarioNombre' => $row['usuarioNombre'],
            'usuarioCodigo' => $row['usuarioCodigo'],
            'implementos' => [],
            'fecha' => $row['fechaSolicitud']
        ];
    }
    $pendientes[$id]['implementos'][] = [
        'nombre' => $row['implementoNombre'],
        'cantidad' => $row['cantidad']
    ];
}

$activos = [];
foreach ($resultsActivos as $row) {
    $id = $row['prestamoID'];
    if (!isset($activos[$id])) {
        $activos[$id] = [
            'id_crudo' => $id,
            'codigo' => sprintf("%06d", $id),
            'usuarioNombre' => $row['usuarioNombre'],
            'usuarioCodigo' => $row['usuarioCodigo'],
            'implementos' => [],
            'fecha' => $row['fechaAprobacion']
        ];
    }
    $activos[$id]['implementos'][] = [
        'nombre' => $row['implementoNombre'],
        'cantidad' => $row['cantidad']
    ];
}

include 'template/header.php';
?>

<main>
    <section class="hero-section">
        <h2 style="text-align: center; margin-bottom: 20px;">Historial de Préstamos</h2>
        <?php
        if (isset($message)) {
            echo '<p style="text-align: center; color: #1a734d; font-weight: bold;">' . $message . '</p>';
        }
        if (isset($error)) {
            echo '<p style="text-align: center; color: #d12e2e; font-weight: bold;">' . $error . '</p>';
        }
        ?>

        <!-- Tabla de Pedidos Pendientes -->
        <h3 style="text-align: center; margin-top: 20px;">Pedidos Pendientes</h3>
        <?php if (empty($pendientes)): ?>
            <p style="text-align: center; color: #666;">No hay pedidos pendientes.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                <thead>
                    <tr style="background-color: #4CAF50; color: white;">
                        <th style="padding: 12px; border: 1px solid #ddd;">Código Préstamo</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Usuario (Nombre - Código)</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Implementos</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendientes as $loan): ?>
                        <tr>
                            <td style="padding: 12px; border: 1px solid #ddd; text-align: center;"><?php echo $loan['codigo']; ?></td>
                            <td style="padding: 12px; border: 1px solid #ddd;"><?php echo $loan['usuarioNombre'] . ' - ' . $loan['usuarioCodigo']; ?></td>
                            <td style="padding: 12px; border: 1px solid #ddd;">
                                <ul>
                                    <?php foreach ($loan['implementos'] as $imp): ?>
                                        <li><?php echo $imp['nombre'] . ' (Cantidad: ' . $imp['cantidad'] . ')'; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td style="padding: 12px; border: 1px solid #ddd; text-align: center;">
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline;">
                                    <input type="hidden" name="prestamoID" value="<?php echo $loan['id_crudo']; ?>">
                                    <button type="submit" name="accept_loan" class="btn-ingresar" style="padding: 5px 10px; font-size: 0.9em;">Aceptar</button>
                                    <button type="submit" name="reject_loan" class="btn-ingresar" style="padding: 5px 10px; font-size: 0.9em; background-color: #d12e2e;">Rechazar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Tabla de Pedidos Activos -->
        <h3 style="text-align: center; margin-top: 40px;">Pedidos Activos</h3>
        <?php if (empty($activos)): ?>
            <p style="text-align: center; color: #666;">No hay pedidos activos.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                <thead>
                    <tr style="background-color: #4CAF50; color: white;">
                        <th style="padding: 12px; border: 1px solid #ddd;">Código Préstamo</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Usuario (Nombre - Código)</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Implementos</th>
                        <th style="padding: 12px; border: 1px solid #ddd;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activos as $loan): ?>
                        <tr>
                            <td style="padding: 12px; border: 1px solid #ddd; text-align: center;"><?php echo $loan['codigo']; ?></td>
                            <td style="padding: 12px; border: 1px solid #ddd;"><?php echo $loan['usuarioNombre'] . ' - ' . $loan['usuarioCodigo']; ?></td>
                            <td style="padding: 12px; border: 1px solid #ddd;">
                                <ul>
                                    <?php foreach ($loan['implementos'] as $imp): ?>
                                        <li><?php echo $imp['nombre'] . ' (Cantidad: ' . $imp['cantidad'] . ')'; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td style="padding: 12px; border: 1px solid #ddd; text-align: center;">
                                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline;">
                                    <input type="hidden" name="prestamoID" value="<?php echo $loan['id_crudo']; ?>">
                                    <button type="submit" name="return_loan" class="btn-ingresar" style="padding: 5px 10px; font-size: 0.9em;">Devolución</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php include 'template/footer.php'; ?>

</body>
</html>