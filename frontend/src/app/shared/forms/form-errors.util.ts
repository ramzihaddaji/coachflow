import { AbstractControl, FormGroup } from '@angular/forms';

export function applyServerViolations(
  form: FormGroup,
  violations: Record<string, string>,
): void {
  for (const [field, message] of Object.entries(violations)) {
    const control: AbstractControl | null = form.get(field);
    if (control) {
      control.setErrors({ ...(control.errors ?? {}), server: message });
      control.markAsTouched();
    }
  }
}

export function getControlError(
  control: AbstractControl | null,
  customMessages: Record<string, string> = {},
): string | null {
  if (!control || !control.errors || (!control.touched && !control.dirty)) {
    return null;
  }

  if (typeof control.errors['server'] === 'string') {
    return control.errors['server'];
  }

  if (control.hasError('required')) {
    return customMessages['required'] ?? 'Ce champ est requis.';
  }
  if (control.hasError('email')) {
    return customMessages['email'] ?? 'Adresse e-mail invalide.';
  }
  if (control.hasError('minlength')) {
    return customMessages['minlength'] ?? 'Valeur trop courte.';
  }
  if (control.hasError('maxlength')) {
    return customMessages['maxlength'] ?? 'Valeur trop longue.';
  }
  if (control.hasError('pattern')) {
    return customMessages['pattern'] ?? 'Format invalide.';
  }

  return 'Valeur invalide.';
}
