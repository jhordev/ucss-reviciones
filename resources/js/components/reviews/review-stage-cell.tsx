import { Link } from '@inertiajs/react';
import { CalendarClock, Lock, Play } from 'lucide-react';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import {
    ComplianceValue,
    ReviewStatusBadge,
} from '@/components/reviews/review-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { ReviewCell, ReviewStageSummary } from '@/types';

/**
 * State of one course in one stage:
 * started reviews link to their sheet; pending ones can be started while the
 * stage is open (administrators always), show "Vencida" after it closes and
 * the opening date before it opens.
 */
export default function ReviewStageCell({
    review,
    stage,
    canReview,
    isAdmin,
    starting,
    onStart,
}: {
    review: ReviewCell | undefined;
    stage: ReviewStageSummary;
    canReview: boolean;
    isAdmin: boolean;
    starting: boolean;
    onStart: () => void;
}) {
    if (review && review.status !== 'pending') {
        return (
            <Link
                href={ReviewController.show(review.id)}
                className="inline-grid justify-items-center gap-1 rounded-md px-2 py-1 hover:bg-muted"
            >
                <ReviewStatusBadge status={review.status} />
                <ComplianceValue
                    value={review.compliance_percentage}
                    className="text-xs"
                />
            </Link>
        );
    }

    if (stage.criteria_count === 0) {
        return (
            <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                <Lock className="size-3" /> Sin criterios
            </span>
        );
    }

    const canStart = canReview && (stage.is_open || isAdmin);
    const overdue = stage.has_closed;
    const notYetOpen = !stage.is_open && !stage.has_closed;

    return (
        <div className="inline-grid justify-items-center gap-1">
            {overdue && review && (
                <Badge className="border-transparent bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300">
                    Vencida
                </Badge>
            )}
            {overdue && !review && (
                <span className="text-xs text-muted-foreground">
                    Sin revisión
                </span>
            )}
            {notYetOpen && (
                <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                    <CalendarClock className="size-3" />
                    Se habilita el {formatDate(stage.opens_on)}
                </span>
            )}
            {canStart ? (
                <Button
                    size="sm"
                    variant={stage.is_open ? 'default' : 'outline'}
                    disabled={starting}
                    onClick={onStart}
                >
                    <Play className="size-3.5" />
                    {starting ? 'Abriendo...' : 'Comenzar'}
                </Button>
            ) : (
                stage.is_open && <ReviewStatusBadge status="pending" />
            )}
        </div>
    );
}
