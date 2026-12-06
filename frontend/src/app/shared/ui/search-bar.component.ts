import { Component, DestroyRef, effect, inject, input, output } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { debounceTime, distinctUntilChanged } from 'rxjs';

@Component({
  selector: 'app-search-bar',
  standalone: true,
  imports: [ReactiveFormsModule, MatFormFieldModule, MatInputModule],
  template: `
    <mat-form-field appearance="outline" class="search-field" subscriptSizing="dynamic">
      <mat-label>{{ label() }}</mat-label>
      <input
        matInput
        type="search"
        [formControl]="control"
        [placeholder]="placeholder()"
      />
    </mat-form-field>
  `,
  styles: `
    .search-field {
      width: 100%;
      max-width: 320px;
    }
  `,
})
export class SearchBarComponent {
  private readonly destroyRef = inject(DestroyRef);

  readonly label = input<string>('Rechercher');
  readonly placeholder = input<string>('Nom ou prénom…');
  readonly value = input<string>('');
  readonly searchChange = output<string>();

  readonly control = new FormControl<string>('', { nonNullable: true });

  constructor() {
    effect(() => {
      const incoming = this.value();
      if (this.control.value !== incoming) {
        this.control.setValue(incoming, { emitEvent: false });
      }
    });

    this.control.valueChanges
      .pipe(debounceTime(300), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((val) => {
        this.searchChange.emit(val.trim());
      });
  }
}
