import { Form } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { useState } from 'react';
import MoodleAccountController from '@/actions/App/Http/Controllers/Reviews/MoodleAccountController';
import FormField from '@/components/admin/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

/**
 * Sign in to Moodle with the reviewer's own account. Only the access key that
 * Moodle returns is kept; the password is sent to Moodle and discarded.
 */
export default function MoodleAccountDialog() {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <KeyRound /> Conectar mi cuenta de Moodle
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Conectar con el Aula Digital</DialogTitle>
                <DialogDescription>
                    Usa el mismo usuario y contraseña con los que entras a
                    auladigital.ucss.edu.pe. Tu contraseña no se guarda: el
                    sistema solo conserva la llave de acceso que entrega Moodle,
                    y puedes desconectarla cuando quieras. Por seguridad, tras 3
                    intentos fallidos el inicio de sesión se detiene 15 minutos.
                </DialogDescription>
                <Form
                    {...MoodleAccountController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnError={['moodle_password']}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="moodle_username"
                                label="Usuario de Moodle"
                                error={errors.moodle_username}
                                required
                            >
                                <Input
                                    id="moodle_username"
                                    name="moodle_username"
                                    autoComplete="username"
                                    required
                                />
                            </FormField>
                            <FormField
                                id="moodle_password"
                                label="Contraseña de Moodle"
                                error={errors.moodle_password}
                                required
                            >
                                <Input
                                    id="moodle_password"
                                    name="moodle_password"
                                    type="password"
                                    autoComplete="current-password"
                                    required
                                />
                            </FormField>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing
                                        ? 'Conectando...'
                                        : 'Iniciar sesión en Moodle'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
