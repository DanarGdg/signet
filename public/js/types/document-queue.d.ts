/**
 * Type Definition: SIGNET Staff Document Queue
 * Strict Contract for Client-Side State Management & REST APIs
 */

export type QueueStatus = 
    | 'checking_staff' 
    | 'in_verification' 
    | 'waiting_signature' 
    | 'signed' 
    | 'revision_needed' 
    | 'rejected';

export type QueueTab = 'needs_review' | 'in_progress' | 'completed' | 'rejected';

export interface DocumentQueueItem {
    id: number;
    submission_code: string;
    tracking_number?: string;
    title: string;
    document_type_id: number;
    document_type_name: string;
    submitted_by: number;
    student_name: string;
    student_nim: string;
    student_prodi: string;
    student_class?: string;
    created_at: string;
    status: QueueStatus;
    current_step: number;
    route_type: 'pejabat' | 'langsung_dosen' | 'tanda_tangan_mandiri';
    target_signer_name?: string;
    rejection_reason?: string | null;
    letter_number?: string | null;
}

export interface QueueCounts {
    needs_review: number;
    in_progress: number;
    completed: number;
    rejected: number;
    waiting_signature: number;
    completed_today: number;
}

export interface FilterState {
    search: string;
    typeId: number | null;
    tab: QueueTab;
    sortBy: 'date_desc' | 'date_asc';
}

export interface QueueApiResponse {
    success: boolean;
    data: DocumentQueueItem[];
    counts: QueueCounts;
    total: number;
    message?: string;
}

export interface DocumentActionPayload {
    action: 'forward' | 'reject' | 'change_route';
    documentIds: number[];
    reason?: string;
    isPermanentRejection?: boolean;
    routeSteps?: Array<{
        stepOrder: number;
        role: string;
        name: string;
        actionType: 'verify' | 'sign';
    }>;
}
