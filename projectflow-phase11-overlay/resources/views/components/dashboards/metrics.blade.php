@props(['metrics'])

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Average completion time" :value="number_format($metrics['average_completion_hours'], 2).' h'" description="Created to completed" tone="slate" />
    <x-stat-card title="Average review time" :value="number_format($metrics['average_review_hours'], 2).' h'" description="Submission to decision" tone="slate" />
    <x-stat-card title="Reopened tasks" :value="$metrics['reopened_tasks']" description="Under Review → Changes Required" tone="warning" />
    <x-stat-card title="Completion rate" :value="number_format($metrics['completion_rate'], 1).'%'" description="Completed / total tasks" tone="success" />
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <x-stat-card title="Estimated hours" :value="number_format($metrics['estimated_hours'], 2).' h'" description="Sum of task estimates" tone="slate" />
    <x-stat-card title="Actual hours" :value="number_format($metrics['actual_hours'], 2).' h'" description="Finalized time entries" tone="slate" />
    <x-stat-card
        title="Time variance"
        :value="($metrics['variance_hours'] > 0 ? '+' : '').number_format($metrics['variance_hours'], 2).' h'"
        :description="$metrics['variance_hours'] > 0 ? 'Actual time exceeds estimates' : 'Actual time is within estimates'"
        :tone="$metrics['variance_hours'] > 0 ? 'danger' : 'success'"
    />
</div>
