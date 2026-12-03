export type Option = {
    value: string;
    label: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type Program = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
    campuses_count?: number;
    subjects_count?: number;
};

export type Campus = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
    programs?: Pick<Program, 'id' | 'name'>[];
    program_ids?: number[];
    reviewers?: { id: number; name: string }[];
    reviewer_ids?: number[];
    courses_count?: number;
};

export type AcademicPeriod = {
    id: number;
    code: string;
    name: string;
    starts_on: string;
    ends_on: string;
    total_weeks: number;
    status: 'planned' | 'active' | 'closed';
    courses_count?: number;
    review_stages_count?: number;
};

export type Subject = {
    id: number;
    program_id: number;
    code: string;
    name: string;
    cycle: string;
    credits: number | null;
    is_active: boolean;
    program?: Pick<Program, 'id' | 'name'>;
    courses_count?: number;
};

export type Teacher = {
    id: number;
    document_number: string;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string | null;
    phone: string | null;
    is_active: boolean;
    courses_count?: number;
};

export type Course = {
    id: number;
    academic_period_id: number;
    subject_id: number;
    campus_id: number;
    program_id: number;
    teacher_id: number | null;
    section: string;
    enrolled_students: number;
    moodle_course_id: string | null;
    moodle_url: string | null;
    subject?: Pick<Subject, 'id' | 'code' | 'name' | 'cycle'>;
    campus?: Pick<Campus, 'id' | 'name' | 'reviewers'>;
    program?: Pick<Program, 'id' | 'name'>;
    teacher?: Pick<Teacher, 'id' | 'full_name'> | null;
};

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'reviewer' | 'coordinator';
    is_active: boolean;
    created_at?: string;
    campuses?: { id: number; name: string }[];
    coordinated_campus_id?: number | null;
    coordinated_program_id?: number | null;
    coordinated_campus?: { id: number; name: string } | null;
    coordinated_program?: { id: number; name: string } | null;
};

export type SyllabusVersion = {
    id: number;
    version: number;
    original_name: string;
    notes: string | null;
    is_current: boolean;
    uploaded_by: string | null;
    created_at: string | null;
};

export type LearningUnit = {
    id: number;
    syllabus_id: number;
    number: number;
    name: string;
    learning_outcome: string | null;
    start_week: number;
    end_week: number;
};

export type WeeklyContent = {
    id: number;
    syllabus_id: number;
    learning_unit_id: number | null;
    week_number: number;
    topic: string;
    planned_activities: string | null;
    expected_resources: string | null;
    learning_unit?: Pick<LearningUnit, 'id' | 'number' | 'name'> | null;
};

export type CurrentSyllabus = {
    id: number;
    version: number;
    learning_units: LearningUnit[];
    weekly_contents: WeeklyContent[];
};

export type CourseDetail = {
    id: number;
    section: string;
    enrolled_students: number;
    moodle_course_id: string | null;
    moodle_url: string | null;
    academic_period: Pick<
        AcademicPeriod,
        'id' | 'code' | 'name' | 'total_weeks'
    >;
    subject: Pick<Subject, 'id' | 'code' | 'name' | 'cycle'>;
    campus: Pick<Campus, 'id' | 'name' | 'reviewers'>;
    program: Pick<Program, 'id' | 'name'>;
    teacher: Pick<Teacher, 'id' | 'full_name' | 'email'> | null;
};

export type CriterionCategory = {
    id: number;
    code: string;
    name: string;
    sort_order?: number;
    criteria_count?: number;
};

export type RatingScaleOption = {
    id: number;
    label: string;
    value: number;
};

export type RatingScale = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    options: RatingScaleOption[];
    criteria_count?: number;
};

export type VerificationModeValue = 'automatic' | 'manual' | 'mixed';

export type CriterionListItem = {
    id: number;
    criterion_category_id: number;
    code: string;
    name: string;
    description: string;
    weight: number;
    verification_mode: VerificationModeValue;
    is_required: boolean;
    is_active: boolean;
    sort_order: number;
    review_stages_count: number;
    rating_scale: { id: number; name: string; max_value: number | null };
};

export type CriterionFormData = {
    id: number;
    criterion_category_id: number;
    rating_scale_id: number;
    code: string;
    name: string;
    description: string;
    weight: number;
    verification_mode: VerificationModeValue;
    moodle_check: string | null;
    compliance_conditions: string | null;
    required_evidence: string | null;
    is_required: boolean;
    is_active: boolean;
    review_items_count: number;
};

export type ReviewStage = {
    id: number;
    number: number;
    name: string;
    start_week: number;
    end_week: number;
    opens_on: string | null;
    closes_on: string | null;
    reviews_count: number;
    pending_reviews_count: number;
    in_progress_reviews_count: number;
    completed_reviews_count: number;
    is_open: boolean;
    has_closed: boolean;
    criterion_ids: number[];
};

export type ReviewStatusValue = 'pending' | 'in_progress' | 'completed';

export type ReviewStageSummary = {
    id: number;
    number: number;
    name: string;
    start_week: number;
    end_week: number;
    criteria_count: number;
    is_open: boolean;
    has_closed: boolean;
    opens_on: string | null;
    closes_on: string | null;
};

export type ReviewCell = {
    id: number;
    status: ReviewStatusValue;
    compliance_percentage: number | null;
};

export type ReviewCourseRow = {
    id: number;
    section: string;
    subject: Pick<Subject, 'id' | 'code' | 'name' | 'cycle'>;
    campus: string;
    teacher: string | null;
    reviewer: string | null;
    can_review: boolean;
    reviews: Record<string, ReviewCell>;
};

export type ScaleOption = { label: string; value: number };

export type ReviewItemData = {
    id: number;
    criterion_code: string;
    criterion_name: string;
    criterion_description: string;
    category_name: string;
    weight: number;
    scale_snapshot: ScaleOption[];
    automatic_value: number | null;
    automatic_details: AutomaticDetails | null;
    manual_value: number | null;
    final_value: number | null;
    comment: string | null;
    justification: string | null;
    source: 'automatic' | 'manual' | 'validated' | null;
    max_value: number;
    is_required: boolean;
    compliance_conditions: string | null;
    required_evidence: string | null;
    evaluated_by: string | null;
    evaluated_at: string | null;
};

export type ReviewDetail = {
    id: number;
    status: ReviewStatusValue;
    status_label: string;
    learning_unit_id: number | null;
    learning_unit_name: string | null;
    learning_outcome: string | null;
    enrolled_students: number | null;
    general_observation: string | null;
    score: number | null;
    compliance_percentage: number | null;
    reviewed_at: string | null;
    started_at: string | null;
    completed_at: string | null;
    reviewer: string | null;
};

export type ReviewCourseInfo = {
    id: number;
    section: string;
    moodle_url: string | null;
    subject: { code: string; name: string; cycle: string };
    campus: string;
    program: string;
    period: { code: string; name: string };
    teacher: { full_name: string; email: string | null } | null;
    reviewer: string | null;
};

export type ReviewEvidence = {
    id: number;
    type: 'file' | 'link' | 'moodle_resource' | 'note';
    preview: 'pdf' | 'image' | null;
    original_name: string | null;
    url: string | null;
    description: string | null;
    week_number: number | null;
    size: number | null;
    uploaded_by: string | null;
    created_at: string | null;
    can_delete: boolean;
};

export type ObservationStatusValue =
    | 'pending'
    | 'in_progress'
    | 'partially_resolved'
    | 'resolved'
    | 'not_resolved';

export type ObservationData = {
    id: number;
    criterion_id: number | null;
    criterion: { code: string; name: string } | null;
    week_number: number | null;
    description: string;
    status: ObservationStatusValue;
    status_label: string;
    author: string | null;
    created_at: string | null;
    can_edit?: boolean;
};

export type ObservationFollowUpData = {
    id: number;
    stage: number | null;
    previous_status_label: string;
    new_status: ObservationStatusValue;
    new_status_label: string;
    comment: string | null;
    verified_by: string | null;
    created_at: string | null;
    is_current_review: boolean;
};

export type ObservationToVerify = ObservationData & {
    stage: number;
    history: ObservationFollowUpData[];
};

export type ObservationListItem = {
    id: number;
    description: string;
    week_number: number | null;
    status: ObservationStatusValue;
    status_label: string;
    criterion: { code: string; name: string } | null;
    course: string;
    campus: string;
    teacher: string | null;
    review_id: number;
    stage: number;
    resolved_stage: number | null;
    last_comment: string | null;
    created_at: string | null;
};

export type AutomaticDetails = {
    check: string;
    note: string;
    weeks_found: number[];
    weeks_missing: number[];
    items: string[];
    synced_at: string;
};

export type MoodleSyncRunData = {
    id: number;
    status: 'running' | 'succeeded' | 'failed';
    status_label: string;
    attempts: number;
    error: string | null;
    summary: {
        moodle_course_id: number;
        course_name: string | null;
        teachers?: string[];
        students?: number | null;
        participants_note: string | null;
        account: string | null;
        sections: number;
        modules: number;
        weeks_reached: number[];
        weeks_pending: number[];
        proposed: number;
    } | null;
    started_at: string;
    triggered_by: string | null;
};

export type MoodleReviewInfo = {
    configured: boolean;
    account: {
        fullname: string | null;
        username: string | null;
        connected_at: string | null;
    } | null;
    course_id: number | null;
    checks: number;
    runs: MoodleSyncRunData[];
};
