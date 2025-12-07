import { ActivityFeed } from '@/components/dashboard/activity-feed';
import { ProgressChart } from '@/components/dashboard/progress-chart';
import { QuickActions } from '@/components/dashboard/quick-actions';
import { StatCard } from '@/components/dashboard/stat-card';
import AppLayout from '@/layouts/app-layout';
import formations from '@/routes/formations';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle,
    ClipboardCheck,
    GraduationCap,
    Users,
} from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
    },
];

interface DashboardStats {
    enrollments?: {
        total: number;
        completed: number;
        in_progress: number;
    };
    quizzes?: {
        total: number;
        average_score: number;
    };
    formations?: {
        total: number;
        enrollments?: number;
    };
    corrections?: {
        pending: number;
    };
    users?: {
        total: number;
    };
    recent_activity: Array<{
        id: number;
        type: string;
        title: string;
        progress?: number;
        date: string;
    }>;
}

interface DashboardProps {
    stats: DashboardStats;
    role: 'student' | 'instructor' | 'admin';
}

export default function Dashboard({ stats, role }: DashboardProps) {
    const getQuickActions = () => {
        switch (role) {
            case 'student':
                return [
                    {
                        title: 'Browse Formations',
                        description: 'Explore available courses',
                        href: formations.index().url,
                        icon: BookOpen,
                    },
                    {
                        title: 'My Enrollments',
                        description: 'View your enrolled courses',
                        href: '/enrollments',
                        icon: GraduationCap,
                    },
                ];
            case 'instructor':
                return [
                    {
                        title: 'My Formations',
                        description: 'Manage your courses',
                        href: formations.index().url,
                        icon: BookOpen,
                    },
                    {
                        title: 'Pending Corrections',
                        description: 'Grade student submissions',
                        href: '/instructor/quizzes/corrections',
                        icon: ClipboardCheck,
                    },
                ];
            case 'admin':
                return [
                    {
                        title: 'Manage Formations',
                        description: 'Create and edit courses',
                        href: formations.index().url,
                        icon: BookOpen,
                    },
                    {
                        title: 'Manage Users',
                        description: 'View and manage users',
                        href: '/admin/users',
                        icon: Users,
                    },
                ];
            default:
                return [];
        }
    };

    const getChartData = () => {
        if (role === 'student' && stats.enrollments) {
            return [
                { name: 'Total', value: stats.enrollments.total },
                { name: 'In Progress', value: stats.enrollments.in_progress },
                { name: 'Completed', value: stats.enrollments.completed },
            ];
        }
        return [];
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
                <div>
                    <h1 className="text-3xl font-bold">Dashboard</h1>
                    <p className="text-muted-foreground">
                        Welcome back! Here's what's happening.
                    </p>
                </div>

                {role === 'student' && stats.enrollments && (
                    <>
                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                            <StatCard
                                title="Total Enrollments"
                                value={stats.enrollments.total}
                                icon={BookOpen}
                            />
                            <StatCard
                                title="In Progress"
                                value={stats.enrollments.in_progress}
                                description="Courses you're working on"
                                icon={GraduationCap}
                            />
                            <StatCard
                                title="Completed"
                                value={stats.enrollments.completed}
                                description="Finished courses"
                                icon={CheckCircle}
                            />
                            {stats.quizzes && (
                                <StatCard
                                    title="Average Score"
                                    value={`${stats.quizzes.average_score}%`}
                                    description={`${stats.quizzes.total} quizzes taken`}
                                    icon={ClipboardCheck}
                                />
                            )}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="space-y-4">
                                {getChartData().length > 0 && (
                                    <ProgressChart
                                        title="Enrollment Overview"
                                        data={getChartData()}
                                    />
                                )}
                                <QuickActions actions={getQuickActions()} />
                            </div>
                            <ActivityFeed
                                activities={stats.recent_activity}
                            />
                        </div>
                    </>
                )}

                {role === 'instructor' && stats.formations && (
                    <>
                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <StatCard
                                title="My Formations"
                                value={stats.formations.total}
                                icon={BookOpen}
                            />
                            <StatCard
                                title="Total Enrollments"
                                value={stats.formations.enrollments || 0}
                                description="Students enrolled"
                                icon={Users}
                            />
                            {stats.corrections && (
                                <StatCard
                                    title="Pending Corrections"
                                    value={stats.corrections.pending}
                                    description="Submissions to grade"
                                    icon={ClipboardCheck}
                                />
                            )}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <QuickActions actions={getQuickActions()} />
                            <ActivityFeed
                                activities={stats.recent_activity}
                            />
                        </div>
                    </>
                )}

                {role === 'admin' && (
                    <>
                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                            {stats.users && (
                                <StatCard
                                    title="Total Users"
                                    value={stats.users.total}
                                    icon={Users}
                                />
                            )}
                            {stats.formations && (
                                <StatCard
                                    title="Total Formations"
                                    value={stats.formations.total}
                                    icon={BookOpen}
                                />
                            )}
                            {stats.enrollments && (
                                <StatCard
                                    title="Total Enrollments"
                                    value={stats.enrollments.total}
                                    icon={GraduationCap}
                                />
                            )}
                            {stats.quizzes && (
                                <StatCard
                                    title="Quiz Attempts"
                                    value={stats.quizzes.total}
                                    icon={ClipboardCheck}
                                />
                            )}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <QuickActions actions={getQuickActions()} />
                            <ActivityFeed
                                activities={stats.recent_activity}
                            />
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
