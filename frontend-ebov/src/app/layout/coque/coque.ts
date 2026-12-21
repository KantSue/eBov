import { Component } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { Compte } from '../compte/compte';
import { Menu } from '../menu/menu';

@Component({
  imports: [Compte, Menu, RouterOutlet],
  selector: 'app-coque',
  styleUrl: './coque.scss',
  templateUrl: './coque.html',
})
export class Coque {}
