// The numbers identify rooms in our schematic, not coordinates in Ubisoft artwork.
const basement=['B1','1F','2F'];
const two=['1F','2F'];
const profiles={
    Fortress:['fortress',two,[
        [3,'Hammam',9,'Sitting Room'],[18,'Bedroom',24,"Commander’s Office"],
        [13,'Kitchen',7,'Cafeteria'],[28,'Dormitory',22,'Briefing Room']]],
    Villa:['villa',basement,[
        [3,'Art Storage',9,'Old Office'],[18,'Dining Room',24,'Kitchen'],
        [33,'Aviator',39,'Games Room'],[43,'Trophy Room',37,'Statuary']]],
    Bank:['bank',[...basement,'Roof'],[
        [9,'CCTV',3,'Lockers'],[18,'Open Area',24,'Staff Room'],
        [33,'CEO Office',39,'Exec Lounge'],[28,'Tellers',22,'Archives']]],
    Border:['border',two,[
        [3,'Workshop',9,'Ventilation'],[18,'Armory',24,'Archives'],
        [7,'Supply',13,'Customs'],[12,'Bathroom',2,'Tellers']]],
    Chalet:['chalet',basement,[
        [3,'Wine Cellar',9,'Snow Garage'],[24,'Gaming Room',18,'Bar'],
        [39,'Office',33,'Master Bedroom'],[28,'Kitchen',22,'Dining']]],
    Clubhouse:['clubhouse',basement,[
        [3,'Church',9,'Arsenal'],[18,'Bar',24,'Stock Room'],
        [39,'Bedroom',33,'Gym'],[43,'Cash Room',37,'CCTV']]],
    Consulate:['consulate',basement,[
        [3,'Garage',9,'Cafeteria'],[18,'Piano',24,'Exposition'],
        [33,'Consulate',39,'Meeting'],[28,'Tellers',7,'Servers']]],
    Kafe:['kafe-dostoyevsky',['1F','2F','3F','Roof'],[
        [3,'Service',9,'Kitchen'],[24,'Fireplace',18,'Mining'],
        [39,'Cocktail',33,'Bar'],[28,'Reading',24,'Fireplace']]],
    Lair:['lair',basement,[
        [3,'Lab',9,'Lab Support'],[18,'Bunks',24,'Briefing'],
        [33,'Master Office',39,'R6 Room'],[28,'Armory',22,'Weapon Maintenance']]],
    'Nighthaven Labs':['nighthaven-labs',basement,[
        [3,'Tank',9,'Assembly'],[18,'Control',24,'Storage'],
        [33,'Command',39,'Servers'],[28,'Kitchen',22,'Cafeteria']]],
    Skyscraper:['skyscraper',two,[
        [3,'Kitchen',9,'BBQ'],[18,'Tea Room',24,'Karaoke'],
        [13,'Bedroom',7,'Bathroom'],[28,'Exhibition',22,'Office']]],
};

export function profile(name) {
    const [slug,floors,pairs]=profiles[name] ?? profiles.Bank;
    const labels={};
    for (const [a,x,b,y] of pairs) {labels[a]=x; labels[b]=y;}
    return { floors, labels, pairs, url:'https://www.ubisoft.com/en-us/game/rainbow-six/siege/game-info/maps/'+slug };
}
