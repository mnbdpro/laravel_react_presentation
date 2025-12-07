import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import formations from '@/routes/formations';
import { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { BookOpen, CheckCircle, Clock } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'My Enrollments',
        href: '',
    },
];

interface Enrollment {
    id: number;
    progress_percentage: number;
    status: 'enrolled' | 'in_progress' | 'completed';
    enrolled_at: string;
    completed_at: string | null;
    formation: {
        id: number;
        title: string;
        slug: string;
        description: string;
        duration_hours: number;
        level: string;
        category: {
            id: number;
            name: string;
        };
    };
}

interface EnrollmentsIndexProps {
    enrollments: {
        data: Enrollment[];
        current_page: number;
        last_page: number;
        total: number;
    };
}

const statusLabels = {
    enrolled: 'Non commencé',
    in_progress: 'En cours',
    completed: 'Terminé',
};

const statusColors = {
    enrolled: 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300',
    in_progress: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
};

export default function EnrollmentsIndex({ enrollments: enrollmentsData }: EnrollmentsIndexProps) {
    const formatDate = (dateString: string) => {
        return new Date(dateString).toLocaleDateString('fr-FR', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="My Enrollments" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold">Mes Inscriptions</h1>
                        <p className="text-muted-foreground">
                            Suivez votre progression dans vos formations
                        </p>
                    </div>
                    <div className="text-sm text-muted-foreground">
                        {enrollmentsData.total} inscription{enrollmentsData.total > 1 ? 's' : ''}
                    </div>
                </div>

                {/* Enrollments List */}
                {enrollmentsData.data.length === 0 ? (
                    <Card className="flex items-center justify-center p-12">
                        <div className="text-center">
                            <BookOpen className="mx-auto h-12 w-12 text-muted-foreground" />
                            <h3 className="mt-4 text-lg font-semibold">Aucune inscription</h3>
                            <p className="mt-2 text-sm text-muted-foreground">
                                Vous n'êtes inscrit à aucune formation pour le moment
                            </p>
                            <Link href="/formations" className="mt-4 inline-block">
                                <Button>Découvrir les formations</Button>
                            </Link>
                        </div>
                    </Card>
                ) : (
                    <div className="space-y-4">
                        {enrollmentsData.data.map((enrollment) => (
                            <Card key={enrollment.id} className="transition-all hover:shadow-lg">
                                <CardHeader>
                                    <div className="flex items-start justify-between gap-4">
                                        <div className="flex-1">
                                            <div className="mb-2 flex items-center gap-2">
                                                <Badge variant="outline">
                                                    {enrollment.formation.category.name}
                                                </Badge>
                                                <Badge className={statusColors[enrollment.status]}>
                                                    {statusLabels[enrollment.status]}
                                                </Badge>
                                            </div>
                                            <h3 className="text-xl font-semibold">
                                                {enrollment.formation.title}
                                            </h3>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {enrollment.formation.description}
                                            </p>
                                        </div>
                                        <div className="flex shrink-0 flex-col items-end gap-2">
                                            <div className="text-right">
                                                <div className="text-3xl font-bold text-primary">
                                                    {enrollment.progress_percentage}%
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Progression
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </CardHeader>

                                <CardContent>
                                    {/* Progress Bar */}
                                    <div className="mb-4">
                                        <div className="h-3 w-full overflow-hidden rounded-full bg-secondary">
                                            <div
                                                className="h-full bg-primary transition-all duration-300"
                                                style={{ width: `${enrollment.progress_percentage}%` }}
                                            />
                                        </div>
                                    </div>

                                    {/* Info & Actions */}
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-6 text-sm text-muted-foreground">
                                            <div className="flex items-center gap-2">
                                                <Clock className="h-4 w-4" />
                                                <span>{enrollment.formation.duration_hours}h</span>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <BookOpen className="h-4 w-4" />
                                                <span>Inscrit le {formatDate(enrollment.enrolled_at)}</span>
                                            </div>
                                            {enrollment.completed_at && (
                                                <div className="flex items-center gap-2 text-green-600 dark:text-green-400">
                                                    <CheckCircle className="h-4 w-4" />
                                                    <span>Terminé le {formatDate(enrollment.completed_at)}</span>
                                                </div>
                                            )}
                                        </div>

                                        <div className="flex gap-2">
                                            <Link
                                                href={formations.show({ formation: enrollment.formation.id }).url}
                                            >
                                                <Button variant="outline">
                                                    Voir la formation
                                                </Button>
                                            </Link>
                                            {enrollment.status !== 'completed' && (
                                                <Button>
                                                    Continuer
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                {/* Pagination */}
                {enrollmentsData.last_page > 1 && (
                    <div className="mt-6 flex items-center justify-center gap-2">
                        {Array.from({ length: enrollmentsData.last_page }, (_, i) => i + 1).map((page) => (
                            <Link
                                key={page}
                                href={`/enrollments?page=${page}`}
                                preserveScroll
                            >
                                <Button
                                    variant={page === enrollmentsData.current_page ? 'default' : 'outline'}
                                    size="sm"
                                >
                                    {page}
                                </Button>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
