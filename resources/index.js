/**
 * Punto de entrada público de doma-third-parties. Cada componente, composable o
 * utilidad nueva se exporta aquí para que las apps lo importen desde
 * '@doma-third-parties':
 *
 *     import { ThirdPartyForm, ThirdPartyDetail } from '@doma-third-parties';
 */
export { default as ThirdPartyForm } from './components/ThirdPartyForm.vue';
export { default as ThirdPartyDetail } from './components/ThirdPartyDetail.vue';
export { default as ThirdPartyEmailsField } from './components/fields/ThirdPartyEmailsField.vue';
export {
    createTaxProfileState,
    ensureTaxProfile,
    taxProfilePayload,
    emptyTaxProfileOptions,
} from './utils/thirdPartyTaxProfile.js';
export { saveAdvancedTaxProfile } from './utils/thirdPartyTaxProfileRequests.js';
export {
    THIRD_PARTY_FORMS,
    REQUIRABLE_FIELDS,
    thirdPartyTypeHasForm,
    thirdPartyFormCodes,
    toThirdPartyTypeIdArray,
    emptyThirdPartyRequirements,
    resolveThirdPartyRequirements,
} from './utils/thirdPartyTypeRequirements.js';
// Adjuntos: la sección completa, el modal de clasificar y las utilidades, para los
// módulos que arman su propia pantalla sobre el backend del paquete.
export { default as AttachmentsSection } from './components/sections/AttachmentsSection.vue';
export { default as AttachmentClassifyModal } from './components/sections/AttachmentClassifyModal.vue';
export {
    ATTACHMENT_KINDS,
    EXPIRING_SOON_DAYS,
    createThirdPartyAttachmentsState,
    createPendingAttachment,
    isImageAttachment,
    attachmentFormsFor,
    documentCategoryOptions,
    documentTypeOptions,
    documentClassification,
    documentCategoryKey,
    groupDocumentsByCategory,
    documentFilters,
    filterDocuments,
    documentExpiryState,
    pendingAttachmentsIssue,
    hasPendingAttachmentChanges,
    syncThirdPartyAttachments,
} from './utils/thirdPartyAttachments.js';
export {
    registerThirdPartyExtension,
    thirdPartyExtension,
    ensureThirdPartyExtensionStates,
    collectThirdPartyExtensionErrors,
    thirdPartyExtensionsPayload,
} from './utils/thirdPartyExtensions.js';
// Extensiones del paquete: se registran al importar.
export { EMPLOYEES_FORM, createEmployeeState } from './extensions/employees/index.js';
export {
    checkThirdPartyIdentificationExists,
    findThirdPartyByIdentification,
    cleanThirdPartyFormSpaces,
    collectThirdPartyRequiredFieldErrors,
    collectThirdPartyFormatFieldErrors,
    applyThirdPartyPayloadCleanup,
    validateThirdPartyForm,
    COLOMBIA_COUNTRY_CODE,
    IDENTIFICATION_CODE_NIT,
    IDENTIFICATION_CODE_CITIZEN_ID,
    IDENTIFICATION_NUMBER_MAX_LENGTH,
    isColombiaCountry,
    hasIdentificationTypeSelected,
    usesOpenFullName,
    resolveIdentificationTypeCode,
    isNitIdentificationType,
    isCitizenIdIdentificationType,
    allowsAlphanumericIdentificationNumber,
    sanitizeIdentificationNumber,
    shouldRequireIssuanceCity,
} from './utils/thirdPartyFormValidation.js';
export { computeDv, isValidDv } from './utils/thirdPartyDv.js';
