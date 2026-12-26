import "./bootstrap";
import Alpine from "alpinejs";
import crudPage from "./crud-page";
import filterMenu from "./filter-menu";
import formatters from "./formatters";
import photoPicker from "./photo-picker";
import swipeRow from "./swipe-row";

window.Alpine = Alpine;
Alpine.data("crudPage", crudPage);
Alpine.data("filterMenu", filterMenu);
Alpine.data("photoPicker", photoPicker);
Alpine.data("swipeRow", swipeRow);
Alpine.magic("format", () => formatters);
Alpine.start();
