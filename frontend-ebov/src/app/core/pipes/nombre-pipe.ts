import { Pipe, PipeTransform } from '@angular/core';
import { formatNombre } from '../libelles';

@Pipe({ name: 'nombre' })
export class NombrePipe implements PipeTransform {
    transform(valeur: number | null | undefined): string {
        return formatNombre(valeur);
    }
}
