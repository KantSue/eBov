import { Pipe, PipeTransform } from '@angular/core';
import { formatAr } from '../libelles';

@Pipe({ name: 'ar' })
export class ArPipe implements PipeTransform {
    transform(montant: number | null | undefined): string {
        return formatAr(montant);
    }
}
