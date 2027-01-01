<?php
namespace Tests\Feature;
use App\Models\Role;
use App\Models\User;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SupportCenterTest extends TestCase {
 use RefreshDatabase;
 public function test_support_ticket_lifecycle_and_owner_isolation():void {
  $this->seed();
  $role=Role::where('slug','participant')->value('id');
  $owner=User::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'test-password','role_id'=>$role]);
  $other=User::create(['name'=>'Other','email'=>'other@example.test','password'=>'test-password','role_id'=>$role]);
  $admin=User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'test-password','role_id'=>Role::where('slug','admin')->value('id')]);
  $this->get(route('support.index'))->assertRedirect(route('login'));
  $this->actingAs($owner)->post(route('support.store'),['subject'=>'Private support question','category'=>'booking','body'=>'My private message'])->assertRedirect();
  $ticket=SupportTicket::firstOrFail();
  $this->assertSame($owner->id,$ticket->user_id);
  $this->assertDatabaseHas('support_replies',['support_ticket_id'=>$ticket->id,'user_id'=>$owner->id,'from_admin'=>false]);
  $this->get(route('support.show',$ticket))->assertOk()->assertSee('My private message');
  $this->actingAs($other)->get(route('support.index'))->assertOk()->assertDontSee('Private support question');
  $this->get(route('support.show',$ticket))->assertNotFound();
  $this->post(route('support.reply',$ticket),['body'=>'Unauthorized'])->assertNotFound();
  $this->put(route('admin.support.update',$ticket),['status'=>'closed','priority'=>'high'])->assertForbidden();
  $this->actingAs($admin)->get(route('admin.support.index'))->assertOk()->assertSee('Private support question');
  $this->post(route('admin.support.reply',$ticket),['body'=>'Please confirm your booking'])->assertRedirect();
  $this->assertDatabaseHas('support_tickets',['id'=>$ticket->id,'status'=>'waiting']);
  $this->assertDatabaseHas('notifications',['user_id'=>$owner->id,'title'=>'رد جديد من الدعم الفني']);
  $this->actingAs($owner)->post(route('support.reply',$ticket),['body'=>'Confirmed'])->assertRedirect();
  $this->assertDatabaseHas('support_tickets',['id'=>$ticket->id,'status'=>'open']);
  $this->actingAs($admin)->put(route('admin.support.update',$ticket),['status'=>'closed','priority'=>'high'])->assertRedirect();
  $this->assertDatabaseHas('support_tickets',['id'=>$ticket->id,'status'=>'closed','priority'=>'high']);
  $this->actingAs($owner)->post(route('support.reply',$ticket),['body'=>'Closed ticket'])->assertStatus(409);
  $this->assertDatabaseCount('support_replies',3);
 }
}
