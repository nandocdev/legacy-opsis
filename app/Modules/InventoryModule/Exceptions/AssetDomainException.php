<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Exceptions;

use RuntimeException;

class AssetDomainException extends RuntimeException
{
    public static function duplicateCode(string $code): self
    {
        return new self("Ya existe un bien con el código {$code}.");
    }

    public static function duplicateAssetNumber(string $assetNumber): self
    {
        return new self("Ya existe un bien con el número patrimonial {$assetNumber}.");
    }

    public static function categoryNotFound(int $categoryId): self
    {
        return new self("La categoría {$categoryId} no existe o está inactiva.");
    }

    public static function locationNotFound(int $locationId): self
    {
        return new self("La ubicación {$locationId} no existe o está inactiva.");
    }

    public static function unitNotFound(int $unitId): self
    {
        return new self("La unidad organizativa {$unitId} no existe o está inactiva.");
    }

    public static function invalidCustodian(): self
    {
        return new self('Custodia inválida: employee exige custodian_employee_id y organizational_unit exige custodian_unit_id.');
    }

    public static function retiredIsImmutable(): self
    {
        return new self('Un bien en baja (retired) no admite edición descriptiva; use reversión auditada.');
    }

    public static function assetNotAssignable(string $code, string $status): self
    {
        return new self("El bien {$code} no está disponible para asignación (estado: {$status}).");
    }

    public static function activeAssignmentExists(string $code): self
    {
        return new self("El bien {$code} ya tiene una asignación vigente.");
    }

    public static function employeeNotFound(int $employeeId): self
    {
        return new self("El empleado {$employeeId} no existe o está inactivo.");
    }

    public static function userNotFound(int $userId): self
    {
        return new self("El usuario {$userId} no existe.");
    }

    public static function noActiveAssignment(string $code): self
    {
        return new self("El bien {$code} no tiene asignación vigente para devolver.");
    }

    public static function invalidReturnStatus(string $status): self
    {
        return new self("Estado de retorno inválido: {$status}. La devolución la define el responsable (available, in_maintenance o damaged).");
    }

    public static function transferNotCompatible(string $code, string $status): self
    {
        return new self("El bien {$code} no admite transferencias en su estado actual (estado: {$status}).");
    }

    public static function openTransferExists(string $code): self
    {
        return new self("El bien {$code} ya tiene una transferencia pendiente o aprobada en proceso.");
    }

    public static function transferWithoutChanges(string $code): self
    {
        return new self("La transferencia de {$code} no propone ningún cambio de unidad, ubicación o custodia.");
    }

    public static function invalidTransferTransition(string $number, string $from, string $action): self
    {
        return new self("La transferencia {$number} en estado {$from} no admite la acción {$action}.");
    }

    public static function staleTransferOrigin(string $number): self
    {
        return new self("El origen de la transferencia {$number} cambió desde la solicitud; revise y genere una nueva solicitud.");
    }

    public static function selfApprovalNotAllowed(): self
    {
        return new self('El solicitante no puede aprobar su propia transferencia.');
    }

    public static function rejectionReasonRequired(): self
    {
        return new self('El rechazo de una transferencia exige registrar el motivo.');
    }

    public static function cancellationReasonRequired(): self
    {
        return new self('La cancelación de una transferencia exige registrar el motivo.');
    }

    public static function documentNotFound(int $fileId): self
    {
        return new self("El documento {$fileId} no existe y no puede asociarse a la transferencia.");
    }

    public static function assetNotEligibleForMaintenance(string $code, string $status): self
    {
        return new self("El bien {$code} no admite mantenimiento en su estado actual (estado: {$status}).");
    }

    public static function activeMaintenanceExists(string $code): self
    {
        return new self("El bien {$code} ya tiene un mantenimiento activo en proceso.");
    }

    public static function invalidMaintenanceTransition(string $number, string $from, string $action): self
    {
        return new self("El mantenimiento {$number} en estado {$from} no admite la acción {$action}.");
    }

    public static function maintenanceDiagnosisRequired(string $number): self
    {
        return new self("El mantenimiento {$number} exige registrar el diagnóstico antes de completar la intervención.");
    }

    public static function invalidMaintenanceResult(string $status): self
    {
        return new self("Estado operativo resultante inválido: {$status}. Valores admitidos: available, assigned o damaged. La baja definitiva requiere UC-INV-050.");
    }

    public static function maintenanceResultIncompatibleWithCustody(string $status): self
    {
        return new self("El estado {$status} es incompatible con la custodia vigente del bien; use devolución (UC-INV-011) para liberarlo.");
    }

    public static function maintenanceResolutionRequired(): self
    {
        return new self('Cancelar un mantenimiento con el activo recibido exige resolver su estado operativo y condición.');
    }

    public static function invalidAuditTransition(string $number, string $from, string $action): self
    {
        return new self("La auditoría {$number} en estado {$from} no admite la acción {$action}.");
    }

    public static function auditScopeInvalid(string $detail): self
    {
        return new self("Alcance de auditoría inválido: {$detail}.");
    }

    public static function auditSnapshotEmpty(string $number): self
    {
        return new self("La auditoría {$number} no incluye ningún activo en su alcance.");
    }

    public static function auditFindingDuplicate(): self
    {
        return new self('Ya existe un hallazgo con el mismo código o número de serie en esta auditoría.');
    }

    public static function auditResolutionNotRequired(): self
    {
        return new self('Solo las discrepancias y hallazgos admiten resolución.');
    }

    public static function auditHasPendingItems(string $number): self
    {
        return new self("La auditoría {$number} tiene verificaciones pendientes.");
    }

    public static function auditHasOpenResolutions(string $number): self
    {
        return new self("La auditoría {$number} tiene discrepancias con resolución abierta.");
    }

    public static function auditVerificationClosed(string $number): self
    {
        return new self("La auditoría {$number} no admite verificaciones en su estado actual.");
    }

    public static function auditCorrectionReasonRequired(): self
    {
        return new self('Corregir una verificación registrada exige indicar el motivo.');
    }

    public static function auditRejectionReasonRequired(): self
    {
        return new self('Devolver una auditoría a ejecución exige registrar el motivo.');
    }

    public static function auditCancellationReasonRequired(): self
    {
        return new self('Cancelar una auditoría exige registrar el motivo.');
    }

    public static function auditCorrectiveReferenceInvalid(string $type, int $id): self
    {
        return new self("La referencia correctiva {$type} #{$id} no existe.");
    }

    public static function invalidDisposalTransition(string $number, string $from, string $action): self
    {
        return new self("La disposición {$number} en estado {$from} no admite la acción {$action}.");
    }

    public static function disposalNotEligible(string $code, string $detail): self
    {
        return new self("El bien {$code} no es elegible para disposición: {$detail}.");
    }

    public static function openDisposalExists(string $code): self
    {
        return new self("El bien {$code} ya tiene una disposición activa en proceso.");
    }

    public static function disposalMatrixViolation(string $reason, string $method): self
    {
        return new self("El método {$method} no es admisible para el motivo {$reason}.");
    }

    public static function disposalJustificationRequired(): self
    {
        return new self('La justificación de la disposición es obligatoria (mínimo 10 caracteres; 20 para otro motivo).');
    }

    public static function disposalEvidenceRequired(): self
    {
        return new self('La ejecución exige al menos un documento de respaldo para este motivo y método.');
    }

    public static function disposalAssessmentRequired(string $number): self
    {
        return new self("La disposición {$number} exige una evaluación técnica registrada antes de aprobar.");
    }

    public static function disposalSelfApprovalNotAllowed(): self
    {
        return new self('El solicitante no puede aprobar su propia disposición.');
    }

    public static function disposalRejectionReasonRequired(): self
    {
        return new self('El rechazo de una disposición exige registrar el motivo.');
    }

    public static function disposalCancellationReasonRequired(): self
    {
        return new self('La cancelación de una disposición exige registrar el motivo.');
    }

    public static function disposalSourceNotFound(string $type, int $id): self
    {
        return new self("La referencia de origen {$type} #{$id} no existe.");
    }

    public static function catalogDuplicateCode(string $code): self
    {
        return new self("Ya existe un registro de catálogo con el código {$code}.");
    }

    public static function catalogInUse(string $label): self
    {
        return new self("No se puede desactivar {$label}: tiene bienes asociados.");
    }

    public static function catalogCycleNotAllowed(): self
    {
        return new self('La ubicación padre genera un ciclo en la jerarquía.');
    }
}
