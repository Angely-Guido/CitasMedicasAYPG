import { Component, inject, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required } from '@angular/forms/signals';
import { UsuarioService } from '../../../shared/services/usuario-service';

interface ResetPasswordDialogData {
  usuarioId: number;
  nombre: string;
}

@Component({
  imports: [MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField],
  selector: 'app-frm-reset-password',
  styleUrl: './frm-reset-password.css',
  templateUrl: './frm-reset-password.html',
})
export class FrmResetPassword {
  private readonly data = inject<ResetPasswordDialogData>(MAT_DIALOG_DATA);
  private readonly srvUsuario = inject(UsuarioService);

  readonly nombre = this.data.nombre;
  exito = signal(false);
  guardando = signal(false);
  errorServidor = signal('');

  objReset = signal<{ password: string }>({ password: '' });

  frmReset = form(this.objReset, (s) => {
    required(s.password, { message: 'La contraseña temporal es requerida' });
    minLength(s.password, 8, { message: 'La contraseña debe tener al menos 8 caracteres' });
    maxLength(s.password, 64, { message: 'La contraseña no puede tener más de 64 caracteres' });
  }, {
    submission: {
      action: async () => {
        this.resetear();
      }
    }
  });

  private resetear() {
    if (this.guardando()) {
      return;
    }
    this.errorServidor.set('');
    this.guardando.set(true);
    this.srvUsuario.resetearPassword(this.data.usuarioId, this.objReset().password).subscribe({
      next: () => {
        this.guardando.set(false);
        this.objReset.set({ password: '' }); // no se conserva la contraseña en pantalla
        this.exito.set(true);
      },
      error: (error: HttpErrorResponse) => {
        this.guardando.set(false);
        this.errorServidor.set(this.mensajeError(error));
      },
    });
  }

  private mensajeError(error: HttpErrorResponse): string {
    const cuerpo = error.error;
    if (typeof cuerpo?.error === 'string') {
      return cuerpo.error;
    }
    if (cuerpo?.errors) {
      return Object.values<string>(cuerpo.errors).join(' ');
    }
    return 'No se pudo restablecer la contraseña';
  }
}